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

namespace Simplysmart\Shop\Payments\Tpay;

use Illuminate\Http\Request;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\Payment;
use Simplysmart\Shop\Payments\GatewayTransaction;
use Simplysmart\Shop\Payments\InvalidNotification;
use Simplysmart\Shop\Payments\PaymentFailed;
use Simplysmart\Shop\Payments\PaymentGateway;
use Simplysmart\Shop\Payments\PaymentNotification;
use Simplysmart\Shop\Payments\PaymentSettings;
use Simplysmart\Shop\Payments\PaymentUrls;
use Simplysmart\Shop\Support\Money;

/**
 * Tpay OpenAPI: transakcja z przekierowaniem na stronę płatności Tpay (`POST /transactions`, kwota w złotych, nasz
 * token płatności w `hiddenDescription`, adres płatności z `transactionPaymentUrl`), powiadomienie (formularz:
 * `id`, `tr_id`, `tr_amount`, `tr_crc` = nasz token, `tr_status` — `TRUE`/`PAID` opłacona, `CHARGEBACK` zwrot; podpis
 * JWS — Payments\Tpay\TpaySignature — i suma `md5sum` = md5(id . tr_id . kwota z dwoma miejscami . tr_crc . kod
 * bezpieczeństwa)) i zwrot (`POST /transactions/{id}/refunds` z kwotą). Tpay czeka na odpowiedź `TRUE`.
 */
final readonly class TpayGateway implements PaymentGateway
{
    public const string NAME = 'tpay';

    /** Statusy powiadomienia oznaczające opłacenie. */
    public const array PAID_STATUSES = ['TRUE', 'PAID'];

    public const string CHARGEBACK_STATUS = 'CHARGEBACK';

    /** @var list<string> */
    private const array REQUIRED_FIELDS = ['id', 'tr_id', 'tr_amount', 'tr_crc', 'tr_status', 'md5sum'];

    /** @var list<string> Języki strony płatności Tpay. */
    private const array LANGUAGES = ['pl', 'en'];

    public function __construct(
        private TpayApi $api,
        private TpaySignature $signature,
        private PaymentSettings $settings,
    ) {}

    public function name(): string
    {
        return self::NAME;
    }

    public function create(Payment $payment, Order $order, PaymentUrls $urls): GatewayTransaction
    {
        $result = $this->api->post('/transactions', [
            'amount' => self::amount($payment->amount),
            'description' => text('shop::payments.description', ['number' => $order->number], $order->locale),
            'hiddenDescription' => $payment->token,
            'lang' => in_array($order->locale, self::LANGUAGES, true) ? $order->locale : self::LANGUAGES[0],
            'payer' => ['email' => $order->email, 'name' => $order->name],
            'callbacks' => [
                'payerUrls' => ['success' => $urls->success, 'error' => $urls->error],
                'notification' => ['url' => $urls->notification],
            ],
        ]);
        $url = $result['transactionPaymentUrl'] ?? null;
        if (! is_string($url) || ! str_starts_with($url, 'https://')) {
            throw new PaymentFailed('Tpay nie zwrócił adresu płatności.');
        }

        return new GatewayTransaction(self::text($result['transactionId'] ?? null), self::text($result['title'] ?? null), $url);
    }

    public function notification(Request $request): PaymentNotification
    {
        $fields = $request->isJson() ? $request->json()->all() : $request->request->all();
        foreach (self::REQUIRED_FIELDS as $field) {
            if (! isset($fields[$field]) || ! is_scalar($fields[$field]) || (string) $fields[$field] === '') {
                throw new InvalidNotification("Brak pola {$field}.");
            }
        }
        $field = static fn(string $name): string => is_scalar($fields[$name] ?? null) ? (string) $fields[$name] : '';
        $signature = $request->headers->get(TpaySignature::HEADER);
        $this->signature->verify($signature ?? '', $request->getContent());
        $amount = $field('tr_amount');
        if (! is_numeric($amount)) {
            throw new InvalidNotification('Zła kwota powiadomienia.');
        }
        $expected = md5($field('id') . $field('tr_id') . number_format((float) $amount, 2, '.', '') . $field('tr_crc') . $this->settings->securityCode());
        if (! hash_equals($expected, strtolower($field('md5sum')))) {
            throw new InvalidNotification('Zła suma kontrolna powiadomienia.');
        }

        return new PaymentNotification(
            $field('tr_crc'),
            $field('tr_id'),
            (int) round((float) $amount * Money::CENTS),
            in_array($field('tr_status'), self::PAID_STATUSES, true),
            $field('tr_status') === self::CHARGEBACK_STATUS,
        );
    }

    public function refund(Payment $payment, int $amount): void
    {
        $id = $payment->external_id ?? $payment->title;
        if ($id === null) {
            throw new PaymentFailed('Płatność nie ma identyfikatora transakcji Tpay.');
        }
        $this->api->post('/transactions/' . rawurlencode($id) . '/refunds', ['amount' => self::amount($amount)]);
    }

    public function acknowledgement(): string
    {
        return 'TRUE';
    }

    private static function amount(int $cents): float
    {
        return round($cents / Money::CENTS, 2);
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? mb_substr($value, 0, Payment::EXTERNAL_MAX_LENGTH) : null;
    }
}
