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
 * Wartość cechy rozróżniającej na stronie produktu: nazwa, kolor próbnika, adres wariantu z tą wartością (najbliższego
 * wybranemu w pozostałych cechach), czy wybrany wariant ją ma i czy wariant docelowy można kupić.
 */
final readonly class VariantOption
{
    public function __construct(
        public string $name,
        public ?string $color,
        public string $url,
        public bool $selected,
        public bool $available = true,
    ) {}
}
