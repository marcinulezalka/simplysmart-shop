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
use Illuminate\Database\Eloquent\Collection;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Enums\DiscountType;
use Simplysmart\Shop\Models\DiscountCode;

/**
 * Kody rabatowe organizacji: lista panelu, wyszukanie po tokenie i po kodzie wpisanym w koszyku (wielkość liter bez
 * znaczenia) oraz wyliczenie rabatu dla wartości produktów. Procent zaokrągla się do grosza (połówki w górę), kwota nie
 * przekracza wartości produktów, darmowa dostawa nie zmienia wartości produktów. Kod działa, gdy jest włączony,
 * w okresie ważności i od progu wartości produktów.
 */
final readonly class DiscountCodes
{
    /**
     * @return Collection<int, DiscountCode>
     */
    public function all(Organization $organization): Collection
    {
        $query = DiscountCode::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->orderBy(DiscountCode::CODE);

        return $query->get();
    }

    public function find(Organization $organization, string $token): ?DiscountCode
    {
        $query = DiscountCode::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(ColumnNames::TOKEN, $token);

        return $query->first();
    }

    public function byCode(Organization $organization, string $code): ?DiscountCode
    {
        $query = DiscountCode::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(DiscountCode::CODE, self::normalize($code));

        return $query->first();
    }

    public function apply(DiscountCode $code, int $subtotal, ?CarbonImmutable $now = null): AppliedDiscount
    {
        $now ??= CarbonImmutable::now();
        $problem = match (true) {
            ! $code->is_active => AppliedDiscount::INACTIVE,
            $code->starts_at !== null && $code->starts_at->greaterThan($now) => AppliedDiscount::NOT_STARTED,
            $code->ends_at !== null && $code->ends_at->lessThan($now) => AppliedDiscount::EXPIRED,
            $code->min_order_value !== null && $subtotal < $code->min_order_value => AppliedDiscount::MIN_VALUE,
            default => null,
        };
        if ($problem !== null) {
            return new AppliedDiscount($code, 0, false, $problem);
        }

        return new AppliedDiscount($code, self::amount($code, $subtotal), $code->type === DiscountType::FreeShipping);
    }

    /**
     * Kod w zapisie bazy: bez spacji na brzegach, wielkie litery.
     */
    public static function normalize(string $code): string
    {
        return mb_strtoupper(trim($code));
    }

    private static function amount(DiscountCode $code, int $subtotal): int
    {
        return match ($code->type) {
            DiscountType::Percent => min($subtotal, intdiv($subtotal * min($code->value, DiscountCode::MAX_PERCENT) + 50, 100)),
            DiscountType::Amount => min($subtotal, $code->value),
            DiscountType::FreeShipping => 0,
        };
    }
}
