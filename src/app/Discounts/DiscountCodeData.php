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

namespace Simplysmart\Shop\Discounts;

use Carbon\CarbonImmutable;
use Simplysmart\Shop\Enums\DiscountType;

/**
 * Kod rabatowy z formularza panelu: opis, kod (wielkie litery), rodzaj, wartość (procent albo kwota w groszach; przy
 * darmowej dostawie 0), próg wartości produktów w groszach, okres ważności i włączenie.
 */
final readonly class DiscountCodeData
{
    public function __construct(
        public string $name,
        public string $code,
        public DiscountType $type,
        public int $value,
        public ?int $minOrderValue,
        public ?CarbonImmutable $startsAt,
        public ?CarbonImmutable $endsAt,
        public bool $active,
    ) {}
}
