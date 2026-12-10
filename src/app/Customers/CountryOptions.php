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

namespace Simplysmart\Shop\Customers;

use Illuminate\Database\Eloquent\Collection;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Dictionaries\Country;
use Simplysmart\Polygon\Queries\Dictionaries\DefaultEntries;

/**
 * Kraje adresu klienta: włączone kraje słownika polygonu (kraj domyślny pierwszy, reszta po nazwie w języku strony)
 * i kraj domyślny formularza (`DefaultEntries::country()`). Kod pocztowy kraju z wzorcem w POSTAL_PATTERNS jest
 * sprawdzany formatem.
 */
final readonly class CountryOptions
{
    /** Wzorce kodów pocztowych (ISO 3166-1 alfa-2 → wyrażenie). */
    public const array POSTAL_PATTERNS = [
        'PL' => '/^\d{2}-\d{3}$/',
    ];

    public function __construct(private DefaultEntries $defaults) {}

    /**
     * @return Collection<int, Country>
     */
    public function all(): Collection
    {
        $query = Country::query();
        $query->where(ColumnNames::IS_ACTIVE, true);
        $query->orderByDesc(ColumnNames::IS_DEFAULT)->orderBy(ColumnNames::NAME);

        return $query->get();
    }

    public function find(string $token): ?Country
    {
        $query = Country::query();
        $query->where(ColumnNames::IS_ACTIVE, true)->where(ColumnNames::TOKEN, $token);

        return $query->first();
    }

    public function default(): ?Country
    {
        return $this->defaults->country();
    }
}
