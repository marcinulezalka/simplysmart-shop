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

/**
 * Magazyn z formularza panelu: nazwa, kod, czy liczy się do stanu witryny, czy jest domyślny i kolejność.
 */
final readonly class WarehouseData
{
    public function __construct(
        public string $name,
        public string $code,
        public bool $sellable,
        public bool $default,
        public int $sortOrder,
    ) {}
}
