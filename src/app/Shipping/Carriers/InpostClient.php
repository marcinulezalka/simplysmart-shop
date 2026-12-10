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
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Simplysmart\Shop\Enums\ShippingCarrier;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\Shipment;
use Simplysmart\Shop\Models\ShippingMethod;
use Simplysmart\Shop\Shipping\ShippingSettings;
use Simplysmart\Shop\Support\Money;

/**
 * InPost ShipX (produkcja `https://api-shipx-pl.easypack24.net`, sandbox `https://sandbox-api-shipx-pl.easypack24.net`,
 * `Authorization: Bearer`): przesyłka `POST /v1/organizations/{id}/shipments` — paczkomat (`inpost_locker_standard`,
 * szablon paczki, `custom_attributes.target_point`; sposób nadania z `carrier_service` metody, domyślnie
 * `dispatch_order` — odbiór przez kuriera) albo kurier (`inpost_courier_standard`, adres, wymiary w mm i waga w kg).
 * Pobranie: `cod` z kwotą zamówienia, a ubezpieczenie co najmniej na kwotę pobrania (wymagane przy kurierze).
 * ShipX kupuje przesyłkę w tle: numer daje `GET /v1/shipments/{id}`, a etykietę (PDF A6)
 * `POST /v1/organizations/{id}/shipments/labels` dopiero po potwierdzeniu.
 */
final readonly class InpostClient implements CarrierClient
{
    public const string PRODUCTION_URL = 'https://api-shipx-pl.easypack24.net';

    public const string SANDBOX_URL = 'https://sandbox-api-shipx-pl.easypack24.net';

    public const string TRACKING_URL = 'https://inpost.pl/sledzenie-przesylek?number=';

    public const string DEFAULT_SENDING_METHOD = 'dispatch_order';

    /** @var list<string> Stany przed zakupem przesyłki (bez numeru i etykiety). */
    private const array PENDING_STATUSES = ['created', 'offers_prepared', 'offer_selected'];

    /** @var list<string> */
    private const array CANCELLED_STATUSES = ['canceled', 'cancelled'];

    private const int TIMEOUT = 20;

    public function __construct(
        private Http $http,
        private ShippingSettings $settings,
    ) {}

    public function create(Order $order, ?ShippingMethod $method, Parcel $parcel): CarrierShipment
    {
        $recipient = Recipient::of($order);
        $locker = $order->shipping_carrier === ShippingCarrier::InpostLocker;
        $receiver = array_filter([
            'first_name' => $recipient->firstName,
            'last_name' => $recipient->lastName,
            'company_name' => $recipient->company,
            'email' => $recipient->email,
            'phone' => $recipient->phone,
        ], static fn(?string $value): bool => $value !== null && $value !== '');
        $body = ['receiver' => $receiver, 'reference' => $order->number];
        if ($locker) {
            if ($recipient->point === null) {
                throw new CarrierFailed(text('shop::shipping.no_point'));
            }
            $body['service'] = 'inpost_locker_standard';
            $body['parcels'] = [['template' => $parcel->template ?? ShippingMethod::PARCEL_TEMPLATES[0]]];
            $body['custom_attributes'] = ['sending_method' => $method->carrier_service ?? self::DEFAULT_SENDING_METHOD, 'target_point' => $recipient->point];
        } else {
            $body['service'] = 'inpost_courier_standard';
            $body['receiver']['address'] = [
                'street' => $recipient->street,
                'building_number' => $recipient->flat === null ? $recipient->building : $recipient->building . '/' . $recipient->flat,
                'city' => $recipient->city,
                'post_code' => $recipient->postalCode,
                'country_code' => $recipient->countryCode,
            ];
            $body['parcels'] = [[
                'dimensions' => ['length' => (string) ($parcel->length * 10), 'width' => (string) ($parcel->width * 10), 'height' => (string) ($parcel->height * 10), 'unit' => 'mm'],
                'weight' => ['amount' => (string) $parcel->weightKilograms(), 'unit' => 'kg'],
                'is_non_standard' => false,
            ]];
        }
        $insurance = $parcel->insurance;
        if ($order->cash_on_delivery) {
            $body['cod'] = ['amount' => $order->total / Money::CENTS, 'currency' => 'PLN'];
            $insurance = max($insurance, $order->total);
        }
        if ($insurance > 0) {
            $body['insurance'] = ['amount' => $insurance / Money::CENTS, 'currency' => 'PLN'];
        }

        return $this->shipment($this->json($this->send(fn(): Response => $this->request()->post('/v1/organizations/' . rawurlencode($this->organization()) . '/shipments', $body))));
    }

    public function refresh(Shipment $shipment): CarrierShipment
    {
        return $this->shipment($this->json($this->send(fn(): Response => $this->request()->get('/v1/shipments/' . rawurlencode((string) $shipment->external_id)))));
    }

    public function label(Shipment $shipment): string
    {
        $response = $this->send(fn(): Response => $this->request()->accept('application/pdf')->post('/v1/organizations/' . rawurlencode($this->organization()) . '/shipments/labels', [
            'format' => 'Pdf',
            'type' => 'A6',
            'shipment_ids' => [(int) $shipment->external_id],
        ]));
        $this->guard($response);
        if (! str_starts_with($response->body(), '%PDF')) {
            throw new CarrierFailed(text('shop::shipping.label_not_ready'));
        }

        return $response->body();
    }

    /**
     * Sprawdzenie dostępu (komenda `shop:integrations:check`): nazwa organizacji ShipX.
     *
     * @throws CarrierFailed
     */
    public function ping(): string
    {
        $data = $this->json($this->send(fn(): Response => $this->request()->get('/v1/organizations/' . rawurlencode($this->organization()))));

        return is_string($data['name'] ?? null) ? $data['name'] : '';
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private function shipment(array $data): CarrierShipment
    {
        $id = $data['id'] ?? null;
        if (! is_int($id) && ! is_string($id)) {
            throw new CarrierFailed('InPost nie zwrócił identyfikatora przesyłki.');
        }
        $status = is_string($data['status'] ?? null) ? $data['status'] : '';
        $tracking = is_string($data['tracking_number'] ?? null) && $data['tracking_number'] !== '' ? $data['tracking_number'] : null;

        return new CarrierShipment(
            (string) $id,
            $tracking,
            $tracking === null ? null : self::TRACKING_URL . rawurlencode($tracking),
            $tracking !== null && ! in_array($status, self::PENDING_STATUSES, true),
            in_array($status, self::CANCELLED_STATUSES, true),
        );
    }

    /**
     * @return array<array-key, mixed>
     *
     * @throws CarrierFailed
     */
    private function json(Response $response): array
    {
        $this->guard($response);
        $data = $response->json();

        return is_array($data) ? $data : [];
    }

    private function guard(Response $response): void
    {
        if ($response->successful()) {
            return;
        }
        $error = $response->json('error');
        $message = $response->json('message');
        throw new CarrierFailed('InPost: ' . (is_string($message) ? $message : (is_string($error) ? $error : 'HTTP ' . $response->status())));
    }

    private function request(): PendingRequest
    {
        $token = $this->settings->value('inpost.token');
        if ($token === '' || $this->organization() === '') {
            throw new CarrierFailed(text('shop::shipping.not_configured', ['carrier' => 'InPost']));
        }

        return $this->http->baseUrl($this->settings->flag('inpost.sandbox') ? self::SANDBOX_URL : self::PRODUCTION_URL)
            ->timeout(self::TIMEOUT)->acceptJson()->asJson()->withToken($token);
    }

    /**
     * @param \Closure(): Response $call
     *
     * @throws CarrierFailed
     */
    private function send(\Closure $call): Response
    {
        try {
            return $call();
        } catch (ConnectionException) {
            throw new CarrierFailed(text('shop::shipping.no_connection', ['carrier' => 'InPost']));
        }
    }

    private function organization(): string
    {
        return $this->settings->value('inpost.organization_id');
    }
}
