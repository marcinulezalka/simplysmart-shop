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

/**
 * Przesyłka po stronie przewoźnika: identyfikator, numer do śledzenia i adres śledzenia (null — jeszcze nie nadane),
 * czy przesyłka jest potwierdzona (etykieta gotowa) i czy anulowana.
 */
final readonly class CarrierShipment
{
    public function __construct(
        public string $id,
        public ?string $trackingNumber,
        public ?string $trackingUrl,
        public bool $confirmed,
        public bool $cancelled = false,
    ) {}
}
