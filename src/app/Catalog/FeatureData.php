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
 * Cecha albo wartość cechy z formularza panelu: kod (unikalny w organizacji albo w cesze), nazwy w językach sklepu
 * (pierwsza niepusta — nazwa robocza), kolejność oraz — dla cechy — filtr i oś wariantów, dla wartości — kolor.
 */
final readonly class FeatureData
{
    /**
     * @param non-empty-array<string, string> $names język → nazwa
     */
    public function __construct(
        public string $code,
        public array $names,
        public int $sortOrder = 0,
        public bool $filterable = false,
        public bool $variantAxis = false,
        public ?string $color = null,
    ) {}

    public function workingName(): string
    {
        return $this->names[array_key_first($this->names)];
    }
}
