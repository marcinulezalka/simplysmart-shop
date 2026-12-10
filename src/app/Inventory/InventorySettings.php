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

namespace Simplysmart\Shop\Inventory;

use Illuminate\Config\Repository;

/**
 * Config magazynu `shop.inventory` z typami: czas życia rezerwacji w minutach i domyślny bufor bezpieczeństwa
 * stanu w sztukach.
 */
final readonly class InventorySettings
{
    public const int DEFAULT_RESERVATION_MINUTES = 30;

    public function __construct(private Repository $config) {}

    public function reservationMinutes(): int
    {
        return max(1, $this->config->integer('shop.inventory.reservation_minutes', self::DEFAULT_RESERVATION_MINUTES));
    }

    /**
     * Domyślny bufor bezpieczeństwa w sztukach dla wariantów bez własnego (`shop_variants.safety_stock`).
     */
    public function safetyStock(): int
    {
        return max(0, $this->config->integer('shop.inventory.safety_stock', 0));
    }
}
