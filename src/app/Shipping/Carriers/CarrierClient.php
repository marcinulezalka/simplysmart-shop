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

use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\Shipment;
use Simplysmart\Shop\Models\ShippingMethod;

/**
 * Przewoźnik z API: nadanie przesyłki zamówienia, odświeżenie stanu i numeru oraz etykieta PDF. Implementacje:
 * InpostClient, PolkurierClient, ApaczkaClient (Shipping\Carriers\Carriers wybiera po metodzie).
 */
interface CarrierClient
{
    /**
     * @throws CarrierFailed gdy przewoźnik odrzucił przesyłkę albo nie odpowiedział
     */
    public function create(Order $order, ?ShippingMethod $method, Parcel $parcel): CarrierShipment;

    /**
     * @throws CarrierFailed
     */
    public function refresh(Shipment $shipment): CarrierShipment;

    /**
     * Zawartość etykiety PDF.
     *
     * @throws CarrierFailed gdy etykieta nie jest jeszcze gotowa albo przewoźnik odmówił
     */
    public function label(Shipment $shipment): string;
}
