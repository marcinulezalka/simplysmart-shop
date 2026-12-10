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

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Simplysmart\Shop\Models\CatalogColumns;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Models\VariantPrice;

/**
 * Jedyny zapis ceny wariantu: ustawia cenę brutto i cenę przed obniżką (grosze) oraz prowadzi okresy cen
 * (`shop_variant_prices`) dla dyrektywy Omnibus — zmiana ceny zamyka bieżący okres i otwiera nowy, ta sama cena
 * zostawia okres bez zmian. Jedna transakcja.
 */
final readonly class VariantPricing
{
    public function __construct(private ConnectionInterface $database) {}

    public function set(Variant $variant, int $price, ?int $compareAtPrice = null, ?CarbonImmutable $at = null): void
    {
        $at ??= CarbonImmutable::now();

        $this->database->transaction(function () use ($variant, $price, $compareAtPrice, $at): void {
            $current = $this->currentPeriod($variant);

            if ($current === null || $current->price !== $price) {
                $current?->forceFill([VariantPrice::ENDS_AT => $at])->save();
                (new VariantPrice())->forceFill([
                    Variant::FOREIGN_KEY => $variant->id,
                    CatalogColumns::PRICE => $price,
                    VariantPrice::STARTS_AT => $at,
                ])->save();
            }

            $variant->forceFill([CatalogColumns::PRICE => $price, Variant::COMPARE_AT_PRICE => $compareAtPrice])->save();
        });
    }

    /**
     * Otwarty okres ceny wariantu (bez końca), jeśli jest.
     */
    public function currentPeriod(Variant $variant): ?VariantPrice
    {
        $query = VariantPrice::query();
        $query->where(Variant::FOREIGN_KEY, $variant->id)->whereNull(VariantPrice::ENDS_AT);
        $query->orderByDesc(VariantPrice::STARTS_AT);

        return $query->first();
    }
}
