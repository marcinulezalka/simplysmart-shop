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

use Simplysmart\Shop\Catalog\VariantPricing;
use Simplysmart\Shop\Models\CatalogColumns;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Models\VariantPrice;

/**
 * Najniższa cena wariantu z DAYS dni przed obniżką (dyrektywa Omnibus, art. 6a ustawy o informowaniu o cenach): liczona
 * z okresów cen (`shop_variant_prices`), które trwały w oknie DAYS dni przed początkiem bieżącej ceny. Bez obniżki
 * (brak ceny przed obniżką) — null, bo witryna jej nie pokazuje; produkt sprzedawany krócej niż okno — najniższa
 * z dotychczasowych cen, a bez wcześniejszych — bieżąca.
 */
final readonly class LowestRecentPrice
{
    public const int DAYS = 30;

    public function __construct(private VariantPricing $pricing) {}

    public function for(Variant $variant): ?int
    {
        if ($variant->compare_at_price === null) {
            return null;
        }

        $current = $this->pricing->currentPeriod($variant);

        if ($current === null) {
            return $variant->price;
        }

        $windowStart = $current->starts_at->subDays(self::DAYS);
        $query = VariantPrice::query();
        $query->where(Variant::FOREIGN_KEY, $variant->id)->whereKeyNot($current->id);
        $query->where(VariantPrice::STARTS_AT, '<', $current->starts_at);
        $query->where(static fn($period) => $period->whereNull(VariantPrice::ENDS_AT)->orWhere(VariantPrice::ENDS_AT, '>', $windowStart));
        $lowest = $query->min(CatalogColumns::PRICE);

        return is_numeric($lowest) ? (int) $lowest : $current->price;
    }
}
