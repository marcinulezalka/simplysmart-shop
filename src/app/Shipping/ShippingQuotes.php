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

namespace Simplysmart\Shop\Shipping;

use Illuminate\Database\Eloquent\Collection;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\ShippingMethod;
use Simplysmart\Shop\Models\ShippingRate;

/**
 * Metody dostawy dla koszyka: włączone metody organizacji z ceną dla kraju dostawy i wagi paczki (najniższy próg wagowy,
 * który mieści paczkę; metoda bez takiego progu w kraju nie jest dostępna). Darmowa dostawa: od progu wartości produktów
 * metody albo z kodu rabatowego; pobranie tylko w metodach, które na nie pozwalają, z ich dopłatą.
 */
final readonly class ShippingQuotes
{
    /**
     * @return Collection<int, ShippingMethod>
     */
    public function methods(Organization $organization): Collection
    {
        $query = ShippingMethod::query();
        $query->with('rates');
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(ColumnNames::IS_ACTIVE, true)
            ->orderBy(ColumnNames::SORT_ORDER)->orderBy(ColumnNames::ID);

        return $query->get();
    }

    public function hasMethods(Organization $organization): bool
    {
        return $this->methods($organization)->isNotEmpty();
    }

    /**
     * @return list<ShippingQuote>
     */
    public function options(Organization $organization, ?int $countryId, int $weight, int $subtotal, bool $freeShipping): array
    {
        $quotes = [];
        foreach ($this->methods($organization) as $method) {
            $quote = $this->for($method, $countryId, $weight, $subtotal, $freeShipping, false);
            if ($quote !== null) {
                $quotes[] = $quote;
            }
        }

        return $quotes;
    }

    /**
     * Metoda po tokenie z ceną; null — nie ma jej, nie dowozi do kraju albo paczka jest za ciężka, albo pobranie
     * jest niedozwolone.
     */
    public function quote(Organization $organization, string $token, ?int $countryId, int $weight, int $subtotal, bool $freeShipping, bool $cashOnDelivery): ?ShippingQuote
    {
        $method = $this->methods($organization)->firstWhere(ColumnNames::TOKEN, $token);

        return $method instanceof ShippingMethod ? $this->for($method, $countryId, $weight, $subtotal, $freeShipping, $cashOnDelivery) : null;
    }

    private function for(ShippingMethod $method, ?int $countryId, int $weight, int $subtotal, bool $freeShipping, bool $cashOnDelivery): ?ShippingQuote
    {
        if ($countryId === null || ($cashOnDelivery && ! $method->cod_allowed)) {
            return null;
        }
        $rate = $method->rates
            ->filter(static fn(ShippingRate $rate): bool => $rate->country_id === $countryId && ($rate->max_weight === null || $rate->max_weight >= $weight))
            ->sortBy(static fn(ShippingRate $rate): int => $rate->max_weight ?? PHP_INT_MAX)
            ->first();
        if (! $rate instanceof ShippingRate) {
            return null;
        }
        $free = $freeShipping || ($method->free_from !== null && $subtotal >= $method->free_from);

        return new ShippingQuote($method, $free ? 0 : $rate->price, $cashOnDelivery ? $method->cod_fee : 0, $free, $cashOnDelivery);
    }
}
