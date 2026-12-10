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

use Illuminate\Support\Collection;
use Simplysmart\Polygon\Models\Dictionaries\TaxRate;
use Simplysmart\Polygon\Queries\Dictionaries\DefaultEntries;
use Simplysmart\Polygon\Queries\Dictionaries\TaxRatesInForce;

/**
 * Stawki VAT do wyboru w kartotece produktu: obowiązujące dziś w kraju domyślnym sklepu (słownik polygonu, podstawowa
 * pierwsza), a przy zmianie produktu także jego dotychczasowa stawka, nawet jeśli już nie obowiązuje.
 */
final readonly class TaxRateOptions
{
    public function __construct(
        private TaxRatesInForce $rates,
        private DefaultEntries $defaults,
    ) {}

    /**
     * @return Collection<int, TaxRate>
     */
    public function options(?int $currentId = null): Collection
    {
        $options = $this->rates->forCountry($this->defaults->country());

        if ($currentId !== null && ! $options->contains('id', $currentId)) {
            $current = TaxRate::query()->find($currentId);

            if ($current instanceof TaxRate) {
                $options->push($current);
            }
        }

        return $options;
    }

    /**
     * @return list<int>
     */
    public function ids(?int $currentId = null): array
    {
        return array_values($this->options($currentId)->map(static fn(TaxRate $rate): int => $rate->id)->all());
    }

    public function standardId(): ?int
    {
        return $this->rates->standard($this->defaults->country())?->id;
    }
}
