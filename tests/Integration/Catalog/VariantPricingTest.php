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

namespace Simplysmart\Shop\Tests\Integration\Catalog;

use Carbon\CarbonImmutable;
use Simplysmart\Shop\Catalog\VariantPricing;
use Simplysmart\Shop\Models\VariantPrice;
use Simplysmart\Shop\Queries\LowestRecentPrice;

/**
 * Ceny wariantu i dyrektywa Omnibus: zmiana ceny zamyka okres i otwiera nowy, a przy obniżce witryna dostaje najniższą
 * cenę z 30 dni przed jej początkiem.
 */
class VariantPricingTest extends CatalogTestCase
{
    public function test_a_price_change_closes_the_current_period_and_the_same_price_keeps_it(): void
    {
        $variant = $this->variant($this->product());
        $pricing = $this->app->make(VariantPricing::class);

        $pricing->set($variant, 19900, at: CarbonImmutable::parse('2026-11-01 10:00'));
        $pricing->set($variant, 19900, at: CarbonImmutable::parse('2026-11-05 10:00'));
        $pricing->set($variant, 17900, 19900, CarbonImmutable::parse('2026-11-10 10:00'));

        $periods = VariantPrice::query()->orderBy(VariantPrice::STARTS_AT)->get();
        $this->assertSame([19900, 17900], $periods->pluck('price')->all());
        $this->assertSame('2026-11-10 10:00', $periods[0]->ends_at?->format('Y-m-d H:i'));
        $this->assertNull($periods[1]->ends_at);
        $this->assertSame(17900, $variant->refresh()->price);
        $this->assertSame(19900, $variant->compare_at_price);
    }

    public function test_without_a_discount_no_lowest_price_is_shown(): void
    {
        $variant = $this->variant($this->product());
        $this->app->make(VariantPricing::class)->set($variant, 19900);

        $this->assertNull($this->app->make(LowestRecentPrice::class)->for($variant->refresh()));
    }

    public function test_the_lowest_price_counts_only_periods_within_30_days_before_the_discount(): void
    {
        $variant = $this->variant($this->product());
        $pricing = $this->app->make(VariantPricing::class);
        $discount = CarbonImmutable::parse('2026-12-01 00:00');

        $pricing->set($variant, 9900, at: $discount->subDays(60));
        $pricing->set($variant, 15900, at: $discount->subDays(35));
        $pricing->set($variant, 12900, at: $discount->subDays(20));
        $pricing->set($variant, 14900, at: $discount->subDays(5));
        $pricing->set($variant, 9900, 14900, $discount);

        $this->assertSame(12900, $this->app->make(LowestRecentPrice::class)->for($variant->refresh()));
    }

    public function test_a_product_discounted_from_its_first_day_shows_its_current_price(): void
    {
        $variant = $this->variant($this->product());
        $this->app->make(VariantPricing::class)->set($variant, 9900, 14900);

        $this->assertSame(9900, $this->app->make(LowestRecentPrice::class)->for($variant->refresh()));
    }
}
