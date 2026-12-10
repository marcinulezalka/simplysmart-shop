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

use Simplysmart\Shop\Enums\ProductStatus;

/**
 * Kartoteka produktu z formularza panelu: nazwa robocza, stawka VAT, kategoria główna i dodatkowe, wartości cech
 * całego produktu, stan, widoczność i treść w językach sklepu (identyfikatory już sprawdzone w organizacji).
 */
final readonly class ProductData
{
    /**
     * @param list<int> $categoryIds kategorie dodatkowe
     * @param list<int> $featureValueIds wartości cech opisujących cały produkt
     * @param array<string, LocaleContent> $contents
     */
    public function __construct(
        public string $name,
        public int $taxRateId,
        public ?int $categoryId,
        public array $categoryIds,
        public array $featureValueIds,
        public ProductStatus $status,
        public bool $active,
        public array $contents,
    ) {}
}
