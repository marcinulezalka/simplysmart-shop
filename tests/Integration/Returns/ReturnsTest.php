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

namespace Simplysmart\Shop\Tests\Integration\Returns;

use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Simplysmart\Polygon\Enums\InvoiceKind;
use Simplysmart\Polygon\Invoicing\SaveInvoicingAccount;
use Simplysmart\Polygon\Models\Invoice;
use Simplysmart\Polygon\Tests\Fixtures\Fakturownia\FakturowniaStubs;
use Simplysmart\Shop\Enums\PaymentStatus;
use Simplysmart\Shop\Enums\ReturnReason;
use Simplysmart\Shop\Enums\ReturnStatus;
use Simplysmart\Shop\Enums\StockMovementType;
use Simplysmart\Shop\Http\Controllers\Storefront\ReturnController;
use Simplysmart\Shop\Invoicing\OrderInvoices;
use Simplysmart\Shop\Mail\ReturnUpdatedMail;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\OrderItem;
use Simplysmart\Shop\Models\OrderReturn;
use Simplysmart\Shop\Models\Payment;
use Simplysmart\Shop\Models\ShopAccount;
use Simplysmart\Shop\Models\StockMovement;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Returns\OrderReturns;
use Simplysmart\Shop\Returns\ReturnAmounts;
use Simplysmart\Shop\Returns\ReturnData;
use Simplysmart\Shop\Returns\ReturnRejected;
use Simplysmart\Shop\Tests\Integration\Storefront\StorefrontTestCase;

/**
 * Zwroty: kwoty z tego, co klient zapłacił (rabat rozłożony, dostawa przy zwrocie całości), zgłoszenie z konta i dla
 * gościa pod podpisanym adresem, limit sztuk i termin, a potem przyjęcie, towar do magazynu, częściowy zwrot w Tpay
 * i korekta częściowa faktury.
 */
class ReturnsTest extends StorefrontTestCase
{
    private Variant $jacket;

    private Variant $cap;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->jacket = $this->product(['pl' => 'Kurtka'], 33333)->variants()->firstOrFail();
        $this->cap = $this->product(['pl' => 'Czapka'], 2399)->variants()->firstOrFail();
    }

    public function test_amounts_follow_what_was_paid_and_add_delivery_for_the_whole_order(): void
    {
        $order = $this->order(discount: 1000, shipping: 1500);
        [$jacket, $cap] = $order->items->all();

        $first = ReturnAmounts::for($order, [], [$jacket->id => 1]);
        $this->assertSame([[$jacket->id => 33008], 0, 33008], [$first['items'], $first['shipping'], $first['total']]);

        $rest = ReturnAmounts::for($order, [$jacket->id => 1], [$jacket->id => 2, $cap->id => 1]);
        $this->assertSame([[$jacket->id => 66014, $cap->id => 2376], 1500, 69890], [$rest['items'], $rest['shipping'], $rest['total']]);
        $this->assertSame($order->total, $first['total'] + $rest['total'], 'Całe zamówienie wraca co do grosza.');
    }

    public function test_a_customer_requests_a_return_within_limits_and_a_guest_uses_the_signed_link(): void
    {
        $account = $this->zoneAccount('klient@example.com', 'Kasia Klient');
        $this->assertInstanceOf(ShopAccount::class, $account);
        $order = $this->order(account: $account);
        [$jacket] = $order->items->all();
        $this->signInCode($account);
        $this->post(route('shop.auth.pin-setup.store'), ['pin' => self::PIN, 'pin_confirmation' => self::PIN]);

        $this->get(route('shop.orders.show', ['order' => $order->token]))->assertOk()->assertSee('Zwróć produkty');
        $this->post(route('shop.orders.returns.store', ['order' => $order->token]), ['quantities' => [$jacket->id => 4], 'reason' => 'withdrawal'])->assertSessionHasErrors('quantities');
        $this->post(route('shop.orders.returns.store', ['order' => $order->token]), ['quantities' => [$jacket->id => 2], 'reason' => 'damaged', 'note' => 'Rozdarta'])
            ->assertRedirect(route('shop.orders.show', ['order' => $order->token]));

        $return = OrderReturn::query()->sole();
        $this->assertSame([$order->number . '/Z1', ReturnStatus::Requested, ReturnReason::Damaged, 66666], [$return->name, $return->status, $return->reason, $return->refund_amount]);
        Mail::assertQueued(ReturnUpdatedMail::class);

        $guest = $this->order();
        $this->get(route(ReturnController::CREATE, ['order' => $guest->token]))->assertForbidden();
        $url = ReturnController::url(URL::getFacadeRoot(), $this->app->make(OrderReturns::class), $guest);
        $this->get($url)->assertOk()->assertSee('Czapka');
        $this->post(ReturnController::url(URL::getFacadeRoot(), $this->app->make(OrderReturns::class), $guest, ReturnController::STORE), ['quantities' => [$guest->items[1]->id => 1], 'reason' => 'withdrawal'])->assertSessionHasNoErrors();
        $this->assertSame(2, OrderReturn::query()->count());

        $this->travel(31)->days();
        $this->assertFalse($this->app->make(OrderReturns::class)->canReturn($guest->refresh()));
    }

    public function test_the_full_flow_restocks_refunds_in_tpay_and_corrects_the_invoice(): void
    {
        config(['shop.payments.tpay' => ['client_id' => 'k', 'client_secret' => 's', 'security_code' => 'c', 'sandbox' => true]]);
        Http::fake([
            '*account.json*' => FakturowniaStubs::response('account.ok'),
            'openapi.sandbox.tpay.com/oauth/auth' => Http::response(['access_token' => 't', 'expires_in' => 7200]),
            'openapi.sandbox.tpay.com/transactions/*/refunds' => Http::response(['result' => 'success']),
        ]);
        Queue::fake();
        $this->shop->forceFill(['nip' => '5261040828', 'street' => 'ul. Prosta 2', 'postal_code' => '90-001', 'city' => 'Łódź', 'country_code' => 'PL'])->save();
        $this->app->make(SaveInvoicingAccount::class)->save($this->shop, 'sklep', 'secret-api-token', null);
        $order = $this->order(discount: 1000);
        $payment = (new Payment())->forceFill(['organization_id' => $this->shop->id, 'order_id' => $order->id, 'name' => $order->number, 'provider' => 'tpay', 'external_id' => 'ta_1', 'amount' => $order->total, 'status' => PaymentStatus::Paid, 'paid_at' => now()]);
        $payment->save();
        $invoice = $this->app->make(OrderInvoices::class)->issue($order);
        $this->assertInstanceOf(Invoice::class, $invoice);
        $returns = $this->app->make(OrderReturns::class);
        $return = $returns->create($order, new ReturnData([$order->items[0]->id => 1], ReturnReason::Withdrawal, null, null));

        $this->expectRejected(fn() => $returns->refund($return));
        $returns->accept($return);
        $returns->receive($return);
        $this->expectRejected(fn() => $returns->receive(OrderReturn::query()->findOrFail($return->id)));
        $this->assertSame(1, StockMovement::query()->where('type', StockMovementType::CustomerReturn->value)->sole()->quantity, 'Drugie „towar dotarł” nie oddaje towaru drugi raz.');
        $stale = OrderReturn::query()->findOrFail($return->id);
        $returns->refund($return);
        $this->expectRejected(fn() => $returns->refund($stale));
        $this->assertCount(1, Http::recorded(static fn(HttpRequest $request): bool => str_ends_with($request->url(), '/refunds')), 'Drugi „zwróć” nie zleca drugiego zwrotu.');

        $this->assertSame([ReturnStatus::Refunded, 33008, PaymentStatus::Paid], [$return->status, $payment->refresh()->refunded_amount, $payment->status]);
        Http::assertSent(static fn(HttpRequest $request): bool => str_ends_with($request->url(), '/transactions/ta_1/refunds') && $request['amount'] === 330.08);
        $correction = Invoice::query()->where('kind', InvoiceKind::Correction->value)->sole();
        $this->assertSame([$correction->id, '-330.08', '-1.000'], [$return->correction_invoice_id, $correction->total_gross, $correction->items[0]->quantity]);
    }

    public function test_a_cash_on_delivery_return_needs_an_account_and_skips_tpay(): void
    {
        Http::fake();
        $order = $this->order(cod: true);
        $returns = $this->app->make(OrderReturns::class);

        $this->expectRejected(fn() => $returns->create($order, new ReturnData([$order->items[1]->id => 1], ReturnReason::Other, null, null)));
        $return = $returns->create($order, new ReturnData([$order->items[1]->id => 1], ReturnReason::Other, null, 'PL61109010140000071219812874'));
        $returns->accept($return);
        $returns->receive($return);
        $returns->refund($return);

        $this->assertSame(ReturnStatus::Refunded, $return->status);
        Http::assertNothingSent();
    }

    private function expectRejected(\Closure $action): void
    {
        try {
            $action();
            $this->fail('Oczekiwano odmowy zwrotu.');
        } catch (ReturnRejected) {
            $this->addToAssertionCount(1);
        }
    }

    private function order(int $discount = 0, int $shipping = 0, ?ShopAccount $account = null, bool $cod = false): Order
    {
        $address = ['name' => 'Jan Kowalski', 'street' => 'Prosta 1', 'postal_code' => '00-001', 'city' => 'Warszawa', 'country_code' => 'PL', 'country_name' => 'Polska'];
        $subtotal = 3 * 33333 + 2399;
        $order = (new Order())->forceFill([
            'organization_id' => $this->shop->id, 'shop_account_id' => $account?->id, 'number' => '2026/00000' . (Order::query()->count() + 1), 'name' => 'Jan Kowalski',
            'email' => 'jan@example.com', 'subtotal' => $subtotal, 'discount_total' => $discount, 'shipping_total' => $shipping, 'total' => $subtotal - $discount + $shipping,
            'shipping_address' => $address, 'billing_address' => $address, 'locale' => 'pl', 'placed_at' => now(), 'paid_at' => $cod ? null : now(),
            'cash_on_delivery' => $cod, 'shipping_method_name' => $shipping > 0 ? 'Kurier' : null,
        ]);
        $order->save();
        foreach ([[$this->jacket, 'Kurtka', 33333, 3], [$this->cap, 'Czapka', 2399, 1]] as [$variant, $name, $price, $quantity]) {
            (new OrderItem())->forceFill(['order_id' => $order->id, 'variant_id' => $variant->id, 'product_name' => $name, 'sku' => $variant->sku, 'unit_price' => $price, 'tax_rate' => '23.00', 'quantity' => $quantity, 'total' => $price * $quantity])->save();
        }

        return $order->load('items');
    }
}
