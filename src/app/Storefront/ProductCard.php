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
 * Dane karty produktu witryny (`<x-shop::product-card>`): nazwa, adres, cena „od” najtańszego widocznego wariantu,
 * cena przed obniżką i odznaka rabatu, okładka galerii.
 */
final readonly class ProductCard
{
    public function __construct(
        public string $name,
        public string $url,
        public string $price,
        public ?string $oldPrice,
        public ?string $badge,
        public ?string $image,
        public ?string $imageAlt,
    ) {}
}
