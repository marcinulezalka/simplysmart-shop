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

namespace Simplysmart\Shop\Orders;

/**
 * Wybrana metoda dostawy nie obsługuje zamówienia: nie dowozi do kraju dostawy, paczka jest za ciężka, pobranie jest
 * niedozwolone albo brakuje punktu odbioru.
 */
final class ShippingUnavailable extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Wybrana metoda dostawy nie obsługuje zamówienia.');
    }
}
