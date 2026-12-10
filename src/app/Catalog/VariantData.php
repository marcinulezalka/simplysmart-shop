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

namespace Simplysmart\Shop\Catalog;

/**
 * Wariant produktu z formularza panelu: SKU, EAN, cena brutto i cena przed obniżką w groszach, waga w gramach,
 * widoczność, wartości cech rozróżniających warianty (identyfikatory już sprawdzone w organizacji), sprzedaż bez stanu
 * (towar na zamówienie) i bufor bezpieczeństwa stanu w sztukach (null — domyślny z `shop.inventory.safety_stock`).
 */
final readonly class VariantData
{
    /**
     * @param list<int> $axisValueIds
     */
    public function __construct(
        public string $sku,
        public ?string $ean,
        public int $price,
        public ?int $compareAtPrice,
        public ?int $weight,
        public bool $active,
        public array $axisValueIds = [],
        public bool $allowBackorder = false,
        public ?int $safetyStock = null,
    ) {}
}
