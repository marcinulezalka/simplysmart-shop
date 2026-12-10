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
 * Cecha rozróżniająca warianty na stronie produktu (np. „Rozmiar”) z wartościami występującymi w wariantach.
 */
final readonly class VariantAxis
{
    /**
     * @param list<VariantOption> $options
     */
    public function __construct(
        public string $name,
        public array $options,
    ) {}
}
