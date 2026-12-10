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

namespace Simplysmart\Shop\Enums;

/**
 * Przewoźnik metody dostawy (`shop_shipping_methods.carrier`): bez integracji (przesyłkę nadaje się poza sklepem),
 * InPost ShipX (paczkomat albo kurier), Polkurier i Apaczka (brokerzy — usługa w `carrier_service`). Etykiety:
 * `shop::enums.shipping_carrier.*`.
 */
enum ShippingCarrier: string
{
    case Manual = 'manual';
    case InpostLocker = 'inpost_locker';
    case InpostCourier = 'inpost_courier';
    case Polkurier = 'polkurier';
    case Apaczka = 'apaczka';

    public function label(): string
    {
        return text('shop::enums.shipping_carrier.' . $this->value);
    }

    /** Przewoźnik nadaje przesyłki przez API (przycisk „Nadaj przesyłkę” w panelu). */
    public function integrated(): bool
    {
        return $this !== self::Manual;
    }
}
