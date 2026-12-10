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

namespace Simplysmart\Shop\Shipping\Carriers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as Http;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\Shipment;
use Simplysmart\Shop\Models\ShippingMethod;
use Simplysmart\Shop\Shipping\ShippingSettings;
use Simplysmart\Shop\Support\Money;

/**
 * Polkurier WebService (`POST https://api.polkurier.pl/`, sandbox `https://api-sandbox.polkurier.pl/`, JSON
 * `{authorization: {login, token}, apimethod, data}`; odpowiedź zawsze HTTP 200 ze `status` `success` albo `error`):
 * `create_order` (przewoźnik — kod z `carrier_service` metody, np. `INPOST_PACZKOMAT`, `DPD`; paczka w cm i kg; punkt
 * odbioru w `recipient.point_id`; pobranie `COD` na konto `COD_BANK_ACCOUNT`; bez zamawiania kuriera —
 * `nocourierorder`, odbiór zamawia się w panelu Polkurier), `get_status` i `get_label` (PDF w Base64).
 */
final readonly class PolkurierClient implements CarrierClient
{
    public const string PRODUCTION_URL = 'https://api.polkurier.pl/';

    public const string SANDBOX_URL = 'https://api-sandbox.polkurier.pl/';

    public const int DESCRIPTION_MAX_LENGTH = 30;

    /** Stany zamówienia Polkurier: oczekuje (przed potwierdzeniem), anulowane. */
    private const string WAITING = 'O';

    private const string CANCELLED = 'A';

    private const int TIMEOUT = 30;

    public function __construct(
        private Http $http,
        private ShippingSettings $settings,
    ) {}

    public function create(Order $order, ?ShippingMethod $method, Parcel $parcel): CarrierShipment
    {
        $courier = $method?->carrier_service;
        if ($courier === null || $courier === '') {
            throw new CarrierFailed(text('shop::shipping.no_service'));
        }
        $sender = Sender::from($this->settings);
        $recipient = Recipient::of($order);
        $data = [
            'shipmenttype' => 'box',
            'courier' => $courier,
            'description' => mb_substr(text('shop::payments.description', ['number' => $order->number]), 0, self::DESCRIPTION_MAX_LENGTH),
            'sender' => [
                'company' => $sender->name, 'person' => $sender->contact(), 'street' => $sender->street, 'housenumber' => $sender->building,
                'postcode' => $sender->postalCode, 'city' => $sender->city, 'email' => $sender->email, 'phone' => $sender->phone, 'country' => $sender->countryCode,
            ],
            'recipient' => array_filter([
                'company' => $recipient->company, 'person' => $recipient->fullName(), 'street' => $recipient->street, 'housenumber' => $recipient->building,
                'flatnumber' => $recipient->flat, 'postcode' => $recipient->postalCode, 'city' => $recipient->city, 'email' => $recipient->email,
                'phone' => $recipient->phone, 'country' => $recipient->countryCode, 'point_id' => $recipient->point,
            ], static fn(?string $value): bool => $value !== null && $value !== ''),
            'packs' => [['length' => $parcel->length, 'width' => $parcel->width, 'height' => $parcel->height, 'weight' => $parcel->weightKilograms(), 'amount' => 1, 'type' => 'ST']],
            'insurance' => $parcel->insurance / Money::CENTS,
            'pickup' => ['nocourierorder' => true],
            'external_order_number' => $order->number,
        ];
        if ($order->cash_on_delivery) {
            $account = $this->settings->value('cod_bank_account');
            if ($account === '') {
                throw new CarrierFailed(text('shop::shipping.no_cod_account'));
            }
            $data['COD'] = ['codamount' => $order->total / Money::CENTS, 'codtype' => 'S', 'return_cod' => 'BA', 'codbankaccount' => $account];
            $data['insurance'] = max($data['insurance'], $order->total / Money::CENTS);
        }
        $result = $this->call('create_order', $data);
        $number = $result['order_number'] ?? null;
        if (! is_string($number) || $number === '') {
            throw new CarrierFailed('Polkurier nie zwrócił numeru zamówienia.');
        }
        $labels = $result['label'] ?? [];
        $tracking = is_array($labels) && is_string($labels[0] ?? null) ? $labels[0] : null;
        $url = is_string($result['url_tracktrace'] ?? null) ? $result['url_tracktrace'] : null;

        return new CarrierShipment($number, $tracking, $url, $tracking !== null);
    }

    public function refresh(Shipment $shipment): CarrierShipment
    {
        $result = $this->call('get_status', ['orderno' => (string) $shipment->external_id]);
        $status = is_string($result['status_code'] ?? null) ? $result['status_code'] : self::WAITING;

        return new CarrierShipment(
            (string) $shipment->external_id,
            $shipment->tracking_number,
            $shipment->tracking_url,
            $status !== self::WAITING && $status !== self::CANCELLED,
            $status === self::CANCELLED,
        );
    }

    public function label(Shipment $shipment): string
    {
        $result = $this->call('get_label', ['orderno' => [(string) $shipment->external_id]]);
        $encoded = $result['file'] ?? $result['label'] ?? $result[0] ?? null;
        $pdf = is_string($encoded) ? base64_decode($encoded, true) : false;
        if ($pdf === false || ! str_starts_with($pdf, '%PDF')) {
            throw new CarrierFailed(text('shop::shipping.label_not_ready'));
        }

        return $pdf;
    }

    /**
     * Sprawdzenie dostępu (komenda `shop:integrations:check`): kody przewoźników konta (do `carrier_service` metod).
     *
     * @return list<string>
     *
     * @throws CarrierFailed
     */
    public function ping(): array
    {
        $codes = [];
        foreach ($this->call('available_carriers', []) as $carrier) {
            $code = is_array($carrier) ? ($carrier['servicecode'] ?? $carrier['code'] ?? null) : $carrier;
            if (is_string($code) && $code !== '') {
                $codes[] = $code;
            }
        }

        return $codes;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<array-key, mixed>
     *
     * @throws CarrierFailed
     */
    private function call(string $method, array $data): array
    {
        $login = $this->settings->value('polkurier.login');
        $token = $this->settings->value('polkurier.token');
        if ($login === '' || $token === '') {
            throw new CarrierFailed(text('shop::shipping.not_configured', ['carrier' => 'Polkurier']));
        }
        try {
            $response = $this->http->timeout(self::TIMEOUT)->acceptJson()->asJson()->post(
                $this->settings->flag('polkurier.sandbox') ? self::SANDBOX_URL : self::PRODUCTION_URL,
                ['authorization' => ['login' => $login, 'token' => $token], 'apimethod' => $method, 'data' => $data],
            );
        } catch (ConnectionException) {
            throw new CarrierFailed(text('shop::shipping.no_connection', ['carrier' => 'Polkurier']));
        }
        $body = $response->json();
        if (! is_array($body) || ($body['status'] ?? null) !== 'success') {
            $message = is_array($body) && is_string($body['response'] ?? null) ? $body['response'] : 'HTTP ' . $response->status();
            throw new CarrierFailed('Polkurier: ' . $message);
        }
        $result = $body['response'] ?? [];

        return is_array($result) ? $result : ['file' => $result];
    }
}
