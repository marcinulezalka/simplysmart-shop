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

namespace Simplysmart\Shop\Tests\Integration\Admin;

use Simplysmart\Shop\Models\Feature;
use Simplysmart\Shop\Models\FeatureValue;

/**
 * Sekcja „Cechy” panelu: cechy z nazwami w językach sklepu i kodem z nazwy, wartości z kolorem, ochrona wartości
 * w użyciu.
 */
class FeaturesTest extends AdminTestCase
{
    public function test_a_feature_and_its_values_are_created_with_names_in_each_language(): void
    {
        $this->signInWithRole('content');

        $this->post(route('shop_admin.catalog.features.store'), ['names' => ['pl' => 'Kolor', 'en' => 'Colour'], 'is_variant_axis' => '1', 'is_filterable' => '1'])->assertRedirect();
        $feature = Feature::query()->sole();
        $this->post(route('shop_admin.catalog.features.values.store', ['feature' => $feature->token]), ['names' => ['pl' => 'Czarny', 'en' => 'Black'], 'color' => '#111827'])->assertRedirect();
        $this->post(route('shop_admin.catalog.features.values.store', ['feature' => $feature->token]), ['names' => ['pl' => 'Czarny']])->assertRedirect();

        $this->assertSame(['kolor', 'Kolor', 'Colour', true, true], [$feature->code, $feature->name, $feature->translatedName('en'), $feature->is_variant_axis, $feature->is_filterable]);
        $this->assertSame(['czarny', 'czarny-2'], FeatureValue::query()->orderBy('id')->pluck('code')->all());
        $this->assertSame('#111827', FeatureValue::query()->where('code', 'czarny')->value('color'));
        $this->get(route('shop_admin.catalog.features.index'))->assertOk()->assertSee('Czarny · #111827');
    }

    public function test_a_duplicate_code_and_a_wrong_colour_are_rejected(): void
    {
        $this->signInWithRole('content');
        $this->post(route('shop_admin.catalog.features.store'), ['names' => ['pl' => 'Rozmiar'], 'code' => 'rozmiar']);

        $this->post(route('shop_admin.catalog.features.store'), ['names' => ['pl' => 'Rozmiar 2'], 'code' => 'rozmiar'])->assertSessionHasErrors('code');
        $feature = Feature::query()->sole();
        $this->post(route('shop_admin.catalog.features.values.store', ['feature' => $feature->token]), ['names' => ['pl' => 'M'], 'color' => 'red'])->assertSessionHasErrors('color');
    }

    public function test_a_value_in_use_cannot_be_deleted(): void
    {
        $this->signInWithRole('content');
        $this->post(route('shop_admin.catalog.features.store'), ['names' => ['pl' => 'Materiał']]);
        $feature = Feature::query()->sole();
        $this->post(route('shop_admin.catalog.features.values.store', ['feature' => $feature->token]), ['names' => ['pl' => 'Len']]);
        $value = FeatureValue::query()->sole();
        $product = $this->productUsing($value);

        $this->delete(route('shop_admin.catalog.features.values.destroy', ['value' => $value->token]))->assertSessionHasErrors('value');
        $this->delete(route('shop_admin.catalog.features.destroy', ['feature' => $feature->token]))->assertSessionHasErrors('feature');

        $product->featureValues()->detach();
        $this->delete(route('shop_admin.catalog.features.values.destroy', ['value' => $value->token]))->assertRedirect();
        $this->assertSoftDeleted($value);
    }

    private function productUsing(FeatureValue $value): \Simplysmart\Shop\Models\Product
    {
        $rate = (new \Simplysmart\Polygon\Models\Dictionaries\TaxRate())->forceFill(['name' => '23%', 'type' => 'standard', 'rate' => 23, 'valid_from' => '2011-01-01']);
        $rate->save();
        $product = (new \Simplysmart\Shop\Models\Product())->forceFill(['name' => 'Koszula', 'organization_id' => $this->organization->id, 'tax_rate_id' => $rate->id]);
        $product->save();
        $product->featureValues()->attach($value->id);

        return $product;
    }
}
