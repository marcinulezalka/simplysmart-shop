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

namespace Simplysmart\Shop\Shipping;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Filesystem\Factory as Storage;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Database\ConnectionInterface;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Enums\OrderStatus;
use Simplysmart\Shop\Enums\ShipmentStatus;
use Simplysmart\Shop\Mail\ShipmentSentMail;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\Shipment;
use Simplysmart\Shop\Models\ShippingMethod;
use Simplysmart\Shop\Providers\ShopServiceProvider;
use Simplysmart\Shop\Shipping\Carriers\CarrierFailed;
use Simplysmart\Shop\Shipping\Carriers\CarrierShipment;
use Simplysmart\Shop\Shipping\Carriers\Carriers;
use Simplysmart\Shop\Shipping\Carriers\Parcel;

/**
 * Przesyłki zamówień (przycisk w panelu): nadanie u przewoźnika metody (zamówienie opłacone albo za pobraniem,
 * nieanulowane), odświeżenie stanu i numeru, etykieta PDF zapisywana na dysku prywatnym (`shop.shipping.labels_disk`)
 * przy pierwszym pobraniu. Kupujący dostaje raz e-mail z numerem przesyłki, gdy tylko numer jest znany.
 */
final readonly class Shipments
{
    public const string LABELS_DIRECTORY = 'shop/labels';

    public function __construct(
        private Carriers $carriers,
        private ShippingSettings $settings,
        private Storage $storage,
        private Mailer $mailer,
        private ConnectionInterface $database,
    ) {}

    public function canShip(Order $order): bool
    {
        return $order->status !== OrderStatus::Cancelled && ($order->isPaid() || $order->cash_on_delivery)
            && $order->shipping_carrier !== null && $order->shipping_carrier->integrated();
    }

    /**
     * Nadaje przesyłkę pod blokadą zamówienia: kolejna (nieanulowana) przesyłka tego zamówienia wymaga $additional —
     * podwójne kliknięcie nie nada drugiej paczki u przewoźnika.
     *
     * @throws CarrierFailed gdy zamówienia nie można nadać, ma już przesyłkę bez $additional albo przewoźnik odmówił
     */
    public function create(Order $order, Parcel $parcel, bool $additional = false): Shipment
    {
        return $this->database->transaction(function () use ($order, $parcel, $additional): Shipment {
            $lock = Order::query();
            $lock->whereKey($order->id)->lockForUpdate()->first();
            $existing = Shipment::query();
            $existing->where(Order::FOREIGN_KEY, $order->id)->where(ColumnNames::STATUS, '!=', ShipmentStatus::Cancelled->value);
            if (! $additional && $existing->exists()) {
                throw new CarrierFailed(text('shop::shipping.already_shipped'));
            }

            return $this->createLocked($order, $parcel);
        });
    }

    /**
     * @throws CarrierFailed
     */
    private function createLocked(Order $order, Parcel $parcel): Shipment
    {
        $carrier = $order->shipping_carrier;
        $client = $carrier === null ? null : $this->carriers->for($carrier);
        if ($carrier === null || $client === null || ! $this->canShip($order)) {
            throw new CarrierFailed(text('shop::shipping.cannot_ship'));
        }
        $method = $order->shipping_method_id === null ? null : ShippingMethod::query()->withoutGlobalScopes()->find($order->shipping_method_id);
        $result = $client->create($order, $method, $parcel);
        $shipment = (new Shipment())->forceFill([
            Organization::FOREIGN_KEY => $order->organization_id,
            Order::FOREIGN_KEY => $order->id,
            ColumnNames::NAME => $order->number,
            Shipment::CARRIER => $carrier,
        ]);
        $this->apply($shipment, $result);

        return $shipment;
    }

    /**
     * @throws CarrierFailed
     */
    public function refresh(Shipment $shipment): void
    {
        $client = $this->carriers->for($shipment->carrier) ?? throw new CarrierFailed(text('shop::shipping.cannot_ship'));
        $this->apply($shipment, $client->refresh($shipment));
    }

    /**
     * Etykieta PDF (z dysku albo od przewoźnika, który ją wtedy zapisuje).
     *
     * @throws CarrierFailed gdy etykieta nie jest jeszcze gotowa
     */
    public function label(Shipment $shipment): string
    {
        $disk = $this->storage->disk($this->settings->labelsDisk());
        if ($shipment->label_path !== null && $disk->exists($shipment->label_path)) {
            return (string) $disk->get($shipment->label_path);
        }
        $client = $this->carriers->for($shipment->carrier) ?? throw new CarrierFailed(text('shop::shipping.cannot_ship'));
        $pdf = $client->label($shipment);
        $path = self::LABELS_DIRECTORY . '/' . $shipment->token . '.pdf';
        $disk->put($path, $pdf);
        $shipment->forceFill([Shipment::LABEL_PATH => $path])->save();

        return $pdf;
    }

    private function apply(Shipment $shipment, CarrierShipment $result): void
    {
        $shipment->forceFill([
            Shipment::EXTERNAL_ID => mb_substr($result->id, 0, Shipment::TEXT_MAX_LENGTH),
            Shipment::TRACKING_NUMBER => $result->trackingNumber === null ? $shipment->tracking_number : mb_substr($result->trackingNumber, 0, Shipment::TEXT_MAX_LENGTH),
            Shipment::TRACKING_URL => $result->trackingUrl === null ? $shipment->tracking_url : mb_substr($result->trackingUrl, 0, Shipment::URL_MAX_LENGTH),
            ColumnNames::STATUS => match (true) {
                $result->cancelled => ShipmentStatus::Cancelled,
                $result->confirmed => ShipmentStatus::Confirmed,
                default => ShipmentStatus::Created,
            },
        ])->save();
        if ($shipment->tracking_number !== null && $shipment->notified_at === null && $shipment->status !== ShipmentStatus::Cancelled) {
            $order = Order::query()->findOrFail($shipment->order_id);
            $this->mailer->to($order->email)->queue((new ShipmentSentMail(ShopServiceProvider::ZONE, $order, $shipment))->forOrganization($order->organization_id));
            $shipment->forceFill([Shipment::NOTIFIED_AT => CarbonImmutable::now()])->save();
        }
    }
}
