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

namespace Simplysmart\Shop\Storefront;

/**
 * Zawężenie listy produktów witryny: kategorie (kategoria z podkategoriami), fraza wyszukiwania, wybrane wartości cech
 * filtrowalnych pogrupowane cechą (w cesze — dowolna z wartości, między cechami — wszystkie) i sortowanie.
 */
final readonly class ProductFilter
{
    /**
     * @param list<int>|null $categoryIds null — cały katalog
     * @param array<int, list<int>> $valueIds id cechy → id wybranych wartości
     */
    public function __construct(
        public ?array $categoryIds = null,
        public ?string $search = null,
        public array $valueIds = [],
        public ProductSort $sort = ProductSort::Recommended,
    ) {}
}
