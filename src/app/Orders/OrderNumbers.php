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

use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\OrderCounter;

/**
 * Numery zamówień `RRRR/NNNNNN`, kolejne w organizacji i roku, bez luk przy równoległych zamówieniach: licznik roku jest
 * blokowany do końca transakcji wywołującego (musi działać w transakcji — Orders\PlaceOrder).
 */
final readonly class OrderNumbers
{
    public const int DIGITS = 6;

    public function next(Organization $organization, int $year): string
    {
        $query = OrderCounter::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(OrderCounter::YEAR, $year)->lockForUpdate();
        $counter = $query->first() ?? (new OrderCounter())->forceFill([
            Organization::FOREIGN_KEY => $organization->id,
            OrderCounter::YEAR => $year,
            OrderCounter::LAST_NUMBER => 0,
        ]);
        $counter->forceFill([OrderCounter::LAST_NUMBER => $counter->last_number + 1])->save();

        return sprintf('%d/%0' . self::DIGITS . 'd', $year, $counter->last_number);
    }
}
