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

use Illuminate\Contracts\Container\Container;
use Simplysmart\Shop\Enums\ShippingCarrier;

/**
 * Klient API przewoźnika metody dostawy: InPost (paczkomat i kurier), Polkurier, Apaczka; metoda bez integracji — null.
 */
final readonly class Carriers
{
    public function __construct(private Container $container) {}

    public function for(ShippingCarrier $carrier): ?CarrierClient
    {
        return match ($carrier) {
            ShippingCarrier::InpostLocker, ShippingCarrier::InpostCourier => $this->container->make(InpostClient::class),
            ShippingCarrier::Polkurier => $this->container->make(PolkurierClient::class),
            ShippingCarrier::Apaczka => $this->container->make(ApaczkaClient::class),
            ShippingCarrier::Manual => null,
        };
    }
}
