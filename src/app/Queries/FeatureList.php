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

namespace Simplysmart\Shop\Queries;

use Illuminate\Database\Eloquent\Collection;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\Feature;
use Simplysmart\Shop\Models\FeatureValue;

/**
 * Cechy organizacji z wartościami w kolejności wyświetlania (`sort_order`, nazwa) i wyszukanie cechy oraz wartości
 * po tokenie w organizacji.
 */
final readonly class FeatureList
{
    /**
     * @return Collection<int, Feature>
     */
    public function all(Organization $organization): Collection
    {
        $query = Feature::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id);
        $query->with(['values' => static fn($values) => $values->orderBy(ColumnNames::SORT_ORDER)->orderBy(ColumnNames::NAME)]);
        $query->orderBy(ColumnNames::SORT_ORDER)->orderBy(ColumnNames::NAME);

        return $query->get();
    }

    public function find(Organization $organization, string $token): ?Feature
    {
        $query = Feature::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(ColumnNames::TOKEN, $token);

        return $query->first();
    }

    public function findValue(Organization $organization, string $token): ?FeatureValue
    {
        $query = FeatureValue::query();
        $query->where(ColumnNames::TOKEN, $token);
        $query->whereHas('feature', static fn($feature) => $feature->where(Organization::FOREIGN_KEY, $organization->id));

        return $query->first();
    }

    /**
     * Identyfikatory wartości cech organizacji o podanych tokenach: tylko cech rozróżniających warianty ($axis true)
     * albo tylko pozostałych ($axis false); obce, nieznane i z drugiej grupy pomija, a z jednej cechy bierze pierwszą.
     *
     * @param list<string> $tokens
     * @return list<int>
     */
    public function valueIds(Organization $organization, array $tokens, bool $axis): array
    {
        if ($tokens === []) {
            return [];
        }

        $query = FeatureValue::query();
        $query->whereIn(ColumnNames::TOKEN, $tokens);
        $query->whereHas('feature', static fn($feature) => $feature->where(Organization::FOREIGN_KEY, $organization->id)->where(Feature::IS_VARIANT_AXIS, $axis));
        $ids = [];

        foreach ($query->get() as $value) {
            $ids[$value->feature_id] ??= $value->id;
        }

        return array_values($ids);
    }
}
