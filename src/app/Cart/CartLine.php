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

namespace Simplysmart\Shop\Cart;

use Simplysmart\Shop\Models\Variant;

/**
 * Pozycja koszyka do pokazania i do zamówienia: wariant, nazwa produktu w języku witryny, nazwa wariantu (null —
 * produkt bez wariantów), adres produktu, miniatura, cena jednostkowa brutto i wartość w groszach, ilość.
 */
final readonly class CartLine
{
    public function __construct(
        public Variant $variant,
        public string $productName,
        public ?string $variantName,
        public string $url,
        public ?string $image,
        public int $unitPrice,
        public int $quantity,
    ) {}

    public function total(): int
    {
        return $this->unitPrice * $this->quantity;
    }
}
