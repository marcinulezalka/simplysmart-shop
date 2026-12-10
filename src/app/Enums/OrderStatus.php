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
 * Stan zamówienia (`shop_orders.status`): złożone (stan zszedł z magazynu, czeka na obsługę — płatności dochodzą
 * w etapie 7), w realizacji, zrealizowane i anulowane (towar wrócił do magazynów). Etykiety: `shop::enums.order_status.*`.
 */
enum OrderStatus: string
{
    case Placed = 'placed';
    case Processing = 'processing';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return text('shop::enums.order_status.' . $this->value);
    }

    /**
     * Stany, do których panel może przejść ręcznie z tego stanu (anulowanie ma osobną akcję, bo oddaje towar).
     *
     * @return list<self>
     */
    public function next(): array
    {
        return match ($this) {
            self::Placed => [self::Processing, self::Completed],
            self::Processing => [self::Completed],
            self::Completed, self::Cancelled => [],
        };
    }

    public function isCancellable(): bool
    {
        return $this === self::Placed || $this === self::Processing;
    }
}
