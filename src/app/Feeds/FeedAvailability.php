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

namespace Simplysmart\Shop\Feeds;

/**
 * Dostępność oferty w feedzie: w magazynie, na zamówienie (sprzedaż bez stanu) albo niedostępna. Wartości są zgodne
 * z Google Merchant i katalogiem Meta; Ceneo dostaje kody `avail` (1 — dostępny, 99 — sprawdź dostępność).
 */
enum FeedAvailability: string
{
    case InStock = 'in_stock';
    case Backorder = 'backorder';
    case OutOfStock = 'out_of_stock';

    public function ceneo(): int
    {
        return $this === self::InStock ? 1 : 99;
    }
}
