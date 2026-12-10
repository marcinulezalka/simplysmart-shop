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
 * Stan przesyłki u przewoźnika (`shop_shipments.status`): utworzona (czeka na potwierdzenie i numer), potwierdzona
 * (jest numer i etykieta), anulowana. Etykiety: `shop::enums.shipment_status.*`.
 */
enum ShipmentStatus: string
{
    case Created = 'created';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return text('shop::enums.shipment_status.' . $this->value);
    }
}
