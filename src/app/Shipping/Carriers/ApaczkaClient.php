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

/**
 * Apaczka Web API v2 (`POST https://www.apaczka.pl/api/v2/<trasa>`, formularz `app_id`, `request` — JSON, `expires`
 * — czas +15 min, `signature` — HMAC-SHA256 z `app_id:trasa:request:expires` kluczem `app_secret`; trasa ze slashem na
 * końcu; odpowiedź HTTP 200 z `status` 200 albo błędem): `order_send/` (usługa — `service_id` z `carrier_service`
 * metody; paczka w cm i kg; punkt odbioru w `receiver.foreign_address_id`; pobranie i wartość w groszach; nadanie
 * `SELF`), `order/{id}/` (numer i śledzenie) i `waybill/{id}/` (etykieta PDF w Base64).
 */
final readonly class ApaczkaClient implements CarrierClient
{
    public const string BASE_URL = 'https://www.apaczka.pl/api/v2/';

    /** Ważność podpisu w sekundach (najwyżej 15 minut). */
    private const int EXPIRES_IN = 900;

    private const int TIMEOUT = 30;

    public function __construct(
        private Http $http,
        private ShippingSettings $settings,
    ) {}

    public function create(Order $order, ?ShippingMethod $method, Parcel $parcel): CarrierShipment
    {
        $service = $method?->carrier_service;
        if ($service === null || ! ctype_digit($service)) {
            throw new CarrierFailed(text('shop::shipping.no_service'));
        }
        $sender = Sender::from($this->settings);
        $recipient = Recipient::of($order);
        $payload = [
            'service_id' => (int) $service,
            'address' => [
                'sender' => [
                    'name' => $sender->name, 'line1' => trim($sender->street . ' ' . $sender->building), 'line2' => '', 'postal_code' => $sender->postalCode,
                    'city' => $sender->city, 'country_code' => $sender->countryCode, 'is_residential' => false, 'contact_person' => $sender->contact(),
                    'email' => $sender->email, 'phone' => $sender->phone,
                ],
                'receiver' => array_filter([
                    'name' => $recipient->company ?? $recipient->fullName(),
                    'line1' => trim($recipient->street . ' ' . $recipient->building . ($recipient->flat === null ? '' : '/' . $recipient->flat)),
                    'line2' => '', 'postal_code' => $recipient->postalCode, 'city' => $recipient->city, 'country_code' => $recipient->countryCode,
                    'is_residential' => $recipient->company === null, 'contact_person' => $recipient->fullName(), 'email' => $recipient->email,
                    'phone' => $recipient->phone, 'foreign_address_id' => $recipient->point,
                ], static fn(string|bool|null $value): bool => $value !== null),
            ],
            'pickup' => ['type' => 'SELF'],
            'shipment' => [[
                'dimension1' => $parcel->length, 'dimension2' => $parcel->width, 'dimension3' => $parcel->height,
                'weight' => $parcel->weightKilograms(), 'is_nstd' => 0, 'shipment_type_code' => 'PACZKA',
            ]],
            'content' => text('shop::payments.description', ['number' => $order->number]),
            'comment' => $order->number,
        ];
        if ($parcel->insurance > 0 || $order->cash_on_delivery) {
            $payload['shipment_value'] = max($parcel->insurance, $order->cash_on_delivery ? $order->total : 0);
        }
        if ($order->cash_on_delivery) {
            $account = $this->settings->value('cod_bank_account');
            if ($account === '') {
                throw new CarrierFailed(text('shop::shipping.no_cod_account'));
            }
            $payload['cod'] = ['amount' => $order->total, 'bankaccount' => $account];
        }

        return $this->shipment($this->call('order_send/', ['order' => $payload]));
    }

    public function refresh(Shipment $shipment): CarrierShipment
    {
        return $this->shipment($this->call('order/' . rawurlencode((string) $shipment->external_id) . '/', []));
    }

    public function label(Shipment $shipment): string
    {
        $result = $this->call('waybill/' . rawurlencode((string) $shipment->external_id) . '/', []);
        $pdf = is_string($result['waybill'] ?? null) ? base64_decode($result['waybill'], true) : false;
        if ($pdf === false || ! str_starts_with($pdf, '%PDF')) {
            throw new CarrierFailed(text('shop::shipping.label_not_ready'));
        }

        return $pdf;
    }

    /**
     * Sprawdzenie dostępu (komenda `shop:integrations:check`): usługi konta jako `service_id` → nazwa (do
     * `carrier_service` metod).
     *
     * @return array<string, string>
     *
     * @throws CarrierFailed
     */
    public function ping(): array
    {
        $result = $this->call('service_structure/', []);
        $services = [];
        foreach (is_array($result['services'] ?? null) ? $result['services'] : $result as $key => $service) {
            $id = is_array($service) ? ($service['service_id'] ?? $key) : $key;
            $name = is_array($service) ? ($service['name'] ?? '') : $service;
            if ((is_int($id) || is_string($id)) && is_string($name)) {
                $services[(string) $id] = $name;
            }
        }

        return $services;
    }

    /**
     * Podpis żądania: HMAC-SHA256 z `app_id:trasa:request:expires`.
     */
    public static function signature(string $appId, string $route, string $request, int $expires, string $secret): string
    {
        return hash_hmac('sha256', sprintf('%s:%s:%s:%s', $appId, $route, $request, $expires), $secret);
    }

    /**
     * @param array<array-key, mixed> $result
     */
    private function shipment(array $result): CarrierShipment
    {
        $order = is_array($result['order'] ?? null) ? $result['order'] : [];
        $id = $order['id'] ?? null;
        if (! is_int($id) && ! is_string($id)) {
            throw new CarrierFailed('Apaczka nie zwróciła identyfikatora zamówienia.');
        }
        $tracking = is_string($order['waybill_number'] ?? null) && $order['waybill_number'] !== '' ? $order['waybill_number'] : null;
        $url = is_string($order['tracking_url'] ?? null) && $order['tracking_url'] !== '' ? $order['tracking_url'] : null;

        return new CarrierShipment((string) $id, $tracking, $url, $tracking !== null);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<array-key, mixed>
     *
     * @throws CarrierFailed
     */
    private function call(string $route, array $payload): array
    {
        $appId = $this->settings->value('apaczka.app_id');
        $secret = $this->settings->value('apaczka.app_secret');
        if ($appId === '' || $secret === '') {
            throw new CarrierFailed(text('shop::shipping.not_configured', ['carrier' => 'Apaczka']));
        }
        $request = json_encode($payload === [] ? new \stdClass() : $payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $expires = time() + self::EXPIRES_IN;
        try {
            $response = $this->http->timeout(self::TIMEOUT)->acceptJson()->asForm()->post(self::BASE_URL . $route, [
                'app_id' => $appId,
                'request' => $request,
                'expires' => $expires,
                'signature' => self::signature($appId, $route, $request, $expires, $secret),
            ]);
        } catch (ConnectionException) {
            throw new CarrierFailed(text('shop::shipping.no_connection', ['carrier' => 'Apaczka']));
        }
        $body = $response->json();
        if (! is_array($body) || ($body['status'] ?? null) !== 200) {
            $message = is_array($body) && is_string($body['message'] ?? null) && $body['message'] !== '' ? $body['message'] : 'HTTP ' . $response->status();
            throw new CarrierFailed('Apaczka: ' . $message);
        }

        return is_array($body['response'] ?? null) ? $body['response'] : [];
    }
}
