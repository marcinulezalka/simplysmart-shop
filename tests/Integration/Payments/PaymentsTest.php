<?php

declare(strict_types=1);

/**
 * This file is part of simplysmart/shop.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

namespace Simplysmart\Shop\Tests\Integration\Payments;

use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Simplysmart\Polygon\Models\Dictionaries\Country;
use Simplysmart\Shop\Enums\OrderStatus;
use Simplysmart\Shop\Enums\PaymentStatus;
use Simplysmart\Shop\Http\Controllers\Storefront\CartController;
use Simplysmart\Shop\Http\Controllers\Storefront\CheckoutController;
use Simplysmart\Shop\Http\Controllers\Storefront\PaymentController;
use Simplysmart\Shop\Mail\OrderCancelledMail;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\Payment;
use Simplysmart\Shop\Models\StockLevel;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Orders\OrderStatuses;
use Simplysmart\Shop\Payments\PaymentEnvironment;
use Simplysmart\Shop\Payments\Tpay\TpaySignature;
use Simplysmart\Shop\Tests\Integration\Storefront\StorefrontTestCase;

/**
 * Płatności Tpay (sandbox, odpowiedzi API udawane): zamówienie przekierowuje na stronę płatności, powiadomienie z ważnym
 * podpisem JWS i sumą md5 opłaca zamówienie (raz), fałszywe powiadomienia są odrzucane, nieopłacone po terminie jest
 * anulowane z mailem, a anulowanie opłaconego zleca zwrot. Klucze płatności czyta osobny plik `.env.payments`.
 */
class PaymentsTest extends StorefrontTestCase
{
    private const string SECURITY_CODE = 'kod-bezpieczenstwa';

    private const string PAYMENT_URL = 'https://secure.sandbox.tpay.com/?title=TR-ABC';

    private Country $poland;

    private Variant $variant;

    private \OpenSSLAsymmetricKey $signingKey;

    private int $refundStatus = 200;

    protected function setUp(): void
    {
        parent::setUp();
        $this->poland = (new Country())->forceFill(['name' => 'Polska', 'alpha_code_2' => 'PL', 'is_default' => true, 'is_active' => true]);
        $this->poland->save();
        config([
            'polygon.country' => 'PL',
            'shop.payments.tpay' => ['client_id' => 'klient', 'client_secret' => 'sekret', 'security_code' => self::SECURITY_CODE, 'sandbox' => true],
        ]);
        $this->variant = $this->product(['pl' => 'Kurtka'], 25000)->variants()->firstOrFail();
        Mail::fake();
        $this->fakeTpay();
    }

    public function test_an_order_goes_to_the_tpay_payment_page(): void
    {
        $order = $this->placeOrder(2);

        $this->assertSame(PaymentStatus::Pending, ($payment = Payment::query()->sole())->status);
        $this->assertSame(['ta_1', 'TR-ABC', 50000], [$payment->external_id, $payment->title, $payment->amount]);
        $this->assertEqualsWithDelta(now()->addHours(24)->timestamp, $order->payment_due_at?->timestamp, 5);
        Http::assertSent(static fn(HttpRequest $request): bool => $request->url() === 'https://openapi.sandbox.tpay.com/transactions'
            && $request->hasHeader('Authorization', 'Bearer token-1')
            && $request['amount'] === 500.0 && $request['hiddenDescription'] === $payment->token
            && $request['callbacks']['notification']['url'] === route(PaymentController::NOTIFY));
    }

    public function test_a_signed_notification_pays_the_order_once(): void
    {
        $order = $this->placeOrder(2);
        $payment = Payment::query()->sole();

        $this->notify($payment, '500.00')->assertOk()->assertSeeText('TRUE');
        $this->notify($payment, '500.00')->assertOk();

        $order->refresh();
        $this->assertNotNull($order->paid_at);
        $this->assertSame(PaymentStatus::Paid, $payment->refresh()->status);
        $this->get(route(CheckoutController::THANKS, ['order' => $order->token]))->assertOk()->assertSee('Opłacone')->assertDontSee('Zapłać');
    }

    public function test_forged_notifications_are_rejected(): void
    {
        $order = $this->placeOrder(1);
        $payment = Payment::query()->sole();

        $this->notify($payment, '250.00', code: 'zly-kod')->assertStatus(400);
        $this->notify($payment, '1.00')->assertStatus(400);
        $foreignKey = openssl_pkey_new(['private_key_bits' => 2048]);
        $this->assertInstanceOf(\OpenSSLAsymmetricKey::class, $foreignKey);
        $this->notify($payment, '250.00', key: $foreignKey)->assertStatus(400);
        $this->post(route(PaymentController::NOTIFY), ['tr_crc' => $payment->token])->assertStatus(400);

        $this->assertNull($order->refresh()->paid_at);
    }

    public function test_unpaid_orders_are_cancelled_after_the_deadline(): void
    {
        $unpaid = $this->placeOrder(2);
        $paid = $this->placeOrder(1);
        $this->notify(Payment::query()->where('order_id', $paid->id)->sole(), '250.00');

        $this->travel(25)->hours();
        $this->artisan('shop:orders:cancel-unpaid')->assertSuccessful();

        $this->assertSame([OrderStatus::Cancelled, OrderStatus::Placed], [$unpaid->refresh()->status, $paid->refresh()->status]);
        $this->assertSame(9, StockLevel::query()->where('variant_id', $this->variant->id)->sole()->quantity);
        Mail::assertQueued(OrderCancelledMail::class, static fn(OrderCancelledMail $mail): bool => $mail->order->is($unpaid));
    }

    public function test_cancelling_a_paid_order_refunds_it_in_tpay(): void
    {
        $order = $this->placeOrder(2);
        $payment = Payment::query()->sole();
        $this->notify($payment, '500.00');

        $this->assertTrue($this->app->make(OrderStatuses::class)->cancel($order->refresh()));

        $this->assertSame(PaymentStatus::Refunded, $payment->refresh()->status);
        Http::assertSent(static fn(HttpRequest $request): bool => $request->url() === 'https://openapi.sandbox.tpay.com/transactions/ta_1/refunds' && $request['amount'] === 500.0);
    }

    public function test_a_refused_refund_is_left_for_a_manual_refund(): void
    {
        $order = $this->placeOrder(1);
        $payment = Payment::query()->sole();
        $this->notify($payment, '250.00');
        $this->refundStatus = 400;

        $this->assertFalse($this->app->make(OrderStatuses::class)->cancel($order->refresh()));
        $this->assertSame(PaymentStatus::RefundFailed, $payment->refresh()->status);
    }

    public function test_payment_keys_come_from_a_separate_env_file(): void
    {
        $directory = sys_get_temp_dir() . '/shop-payments-' . bin2hex(random_bytes(4));
        mkdir($directory);
        file_put_contents($directory . '/.env.payments', "TPAY_CLIENT_ID=abc\nTPAY_SANDBOX=true\n");

        $this->assertSame(['TPAY_CLIENT_ID' => 'abc', 'TPAY_SANDBOX' => 'true'], PaymentEnvironment::load($directory));
        $this->assertSame([], PaymentEnvironment::load($directory, '.env.brak'));
        $this->assertSame([], PaymentEnvironment::load($directory, '../.env'));
        $this->assertFalse(getenv('TPAY_CLIENT_ID'));

        unlink($directory . '/.env.payments');
        rmdir($directory);
    }

    private function placeOrder(int $quantity): Order
    {
        $this->post(route(CartController::ADD), ['variant' => $this->variant->token, 'quantity' => $quantity]);
        $response = $this->post(route(CheckoutController::STORE), [
            'email' => 'gosc@example.com',
            'shipping' => ['name' => 'Jan Kowalski', 'street' => 'Prosta 1', 'postal_code' => '00-001', 'city' => 'Warszawa', 'country' => $this->poland->token],
            'billing_same' => '1',
            'terms' => '1',
        ]);
        $location = (string) $response->headers->get('Location');
        $this->assertStringContainsString('/platnosc?', $location);
        $this->get($location)->assertRedirect(self::PAYMENT_URL);

        return Order::query()->latest('id')->firstOrFail();
    }

    private function notify(Payment $payment, string $amount, string $code = self::SECURITY_CODE, ?\OpenSSLAsymmetricKey $key = null): \Illuminate\Testing\TestResponse
    {
        $fields = ['id' => '12345', 'tr_id' => 'TR-ABC', 'tr_date' => '2026-12-10 12:00:00', 'tr_crc' => $payment->token, 'tr_amount' => $amount, 'tr_paid' => $amount,
            'tr_desc' => 'Zamówienie', 'tr_status' => 'TRUE', 'tr_error' => 'none', 'tr_email' => 'gosc@example.com', 'test_mode' => '1'];
        $fields['md5sum'] = md5($fields['id'] . $fields['tr_id'] . $amount . $payment->token . $code);
        $body = http_build_query($fields);
        $header = TpaySignature::encode((string) json_encode(['alg' => 'RS256', 'x5u' => TpaySignature::SANDBOX_PREFIX . '/x509/notifications-jws.pem']));
        openssl_sign($header . '.' . TpaySignature::encode($body), $signature, $key ?? $this->signingKey, OPENSSL_ALGO_SHA256);

        return $this->call('POST', route(PaymentController::NOTIFY), $fields, [], [], [
            'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
            'HTTP_X_JWS_SIGNATURE' => $header . '..' . TpaySignature::encode((string) $signature),
        ], $body);
    }

    private function fakeTpay(): void
    {
        $rootKey = openssl_pkey_new(['private_key_bits' => 2048]);
        $signingKey = openssl_pkey_new(['private_key_bits' => 2048]);
        $this->assertInstanceOf(\OpenSSLAsymmetricKey::class, $rootKey);
        $this->assertInstanceOf(\OpenSSLAsymmetricKey::class, $signingKey);
        $this->signingKey = $signingKey;
        $rootRequest = openssl_csr_new(['commonName' => 'Tpay JWS Root'], $rootKey);
        $signingRequest = openssl_csr_new(['commonName' => 'Tpay JWS'], $signingKey);
        $this->assertNotFalse($rootRequest);
        $this->assertNotFalse($signingRequest);
        $root = openssl_csr_sign($rootRequest, null, $rootKey, 1);
        $this->assertNotFalse($root);
        $certificate = openssl_csr_sign($signingRequest, $root, $rootKey, 1);
        $this->assertNotFalse($certificate);
        openssl_x509_export($root, $rootPem);
        openssl_x509_export($certificate, $certificatePem);

        Http::fake([
            'openapi.sandbox.tpay.com/oauth/auth' => Http::response(['access_token' => 'token-1', 'expires_in' => 7200, 'token_type' => 'Bearer']),
            'openapi.sandbox.tpay.com/transactions' => Http::response(['result' => 'success', 'transactionId' => 'ta_1', 'title' => 'TR-ABC', 'transactionPaymentUrl' => self::PAYMENT_URL]),
            'openapi.sandbox.tpay.com/transactions/*/refunds' => fn() => Http::response(['result' => $this->refundStatus === 200 ? 'success' : 'failed'], $this->refundStatus),
            'secure.sandbox.tpay.com/x509/tpay-jws-root.pem' => Http::response((string) $rootPem),
            'secure.sandbox.tpay.com/x509/notifications-jws.pem' => Http::response((string) $certificatePem),
        ]);
    }
}
