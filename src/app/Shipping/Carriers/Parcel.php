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

namespace Simplysmart\Shop\Shipping\Carriers;

/**
 * Paczka z formularza nadania: waga w gramach, wymiary w centymetrach, szablon paczkomatu InPost (`small`, `medium`,
 * `large`) i ubezpieczenie brutto w groszach (0 — bez).
 */
final readonly class Parcel
{
    public function __construct(
        public int $weight,
        public int $length,
        public int $width,
        public int $height,
        public ?string $template,
        public int $insurance = 0,
    ) {}

    public function weightKilograms(): float
    {
        return max(0.01, round($this->weight / 1000, 2));
    }
}
