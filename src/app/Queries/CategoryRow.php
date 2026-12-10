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

namespace Simplysmart\Shop\Queries;

use Simplysmart\Shop\Models\Category;

/**
 * Kategoria na liście drzewa: rekord (z tłumaczeniami), głębokość (0 — główna) i etykieta z wcięciem do list wyboru.
 */
final readonly class CategoryRow
{
    public function __construct(
        public Category $category,
        public int $depth,
    ) {}

    public function label(): string
    {
        return str_repeat('— ', $this->depth) . $this->category->name;
    }
}
