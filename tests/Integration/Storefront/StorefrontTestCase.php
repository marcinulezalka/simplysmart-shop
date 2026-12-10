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

namespace Simplysmart\Shop\Tests\Integration\Storefront;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Router;
use Simplysmart\Polygon\Enums\TaxRateType;
use Simplysmart\Polygon\Models\Dictionaries\TaxRate;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Tests\Support\ZonePackageTestCase;
use Simplysmart\Shop\Catalog\CategoryData;
use Simplysmart\Shop\Catalog\CategoryManagement;
use Simplysmart\Shop\Catalog\LocaleContent;
use Simplysmart\Shop\Catalog\ProductData;
use Simplysmart\Shop\Catalog\ProductManagement;
use Simplysmart\Shop\Catalog\VariantData;
use Simplysmart\Shop\Enums\ProductStatus;
use Simplysmart\Shop\Enums\StockMovementType;
use Simplysmart\Shop\Inventory\StockMovements;
use Simplysmart\Shop\Inventory\Warehouses;
use Simplysmart\Shop\Models\Category;
use Simplysmart\Shop\Models\Feature;
use Simplysmart\Shop\Models\FeatureValue;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Providers\ShopServiceProvider;

/**
 * Baza testów witryny: trasy z routes/root.php (lokalnie witryna jest wyłączona — SHOP_STOREFRONT), organizacja sklepu
 * w `shop.storefront.organization`, stawka VAT i pomocnicze zapisy katalogu przez klasy panelu (produkt dostaje
 * domyślnie 10 sztuk w magazynie domyślnym).
 */
abstract class StorefrontTestCase extends ZonePackageTestCase
{
    use RefreshDatabase;

    protected Organization $shop;

    private int $taxRateId;

    protected function zoneName(): string
    {
        return 'shop';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->shop = $this->organization('Sklep witryny');
        config(['shop.storefront.organization' => $this->shop->token]);
        $router = $this->app->make(Router::class);
        $router->group([], ShopServiceProvider::STOREFRONT_ROUTES);
        $router->getRoutes()->refreshNameLookups();
        $rate = (new TaxRate())->forceFill(['name' => '23%', 'type' => TaxRateType::Standard, 'rate' => 23, 'valid_from' => '2011-01-01']);
        $rate->save();
        $this->taxRateId = $rate->id;
    }

    /**
     * @param array<string, string> $names język → nazwa
     */
    protected function category(array $names, ?Category $parent = null, bool $active = true, ?Organization $organization = null): Category
    {
        return $this->app->make(CategoryManagement::class)->create($organization ?? $this->shop, new CategoryData(
            $names['pl'],
            $parent?->id,
            $active,
            0,
            array_map(static fn(string $name): LocaleContent => new LocaleContent($name, null, null, null, null, null), $names),
        ));
    }

    /**
     * @param array<string, string> $names język → nazwa
     * @param list<Category> $categories pierwsza — główna
     * @param list<int> $featureValueIds
     */
    protected function product(array $names, int $price, array $categories = [], ProductStatus $status = ProductStatus::Published, ?int $compareAtPrice = null, array $featureValueIds = [], string $description = '', ?Organization $organization = null, int $stock = 10): Product
    {
        $product = $this->app->make(ProductManagement::class)->create(
            $organization ?? $this->shop,
            new ProductData(
                $names['pl'],
                $this->taxRateId,
                $categories === [] ? null : $categories[0]->id,
                array_map(static fn(Category $category): int => $category->id, $categories),
                $featureValueIds,
                $status,
                true,
                array_map(static fn(string $name): LocaleContent => new LocaleContent($name, null, $description === '' ? null : $description, null, null, null), $names),
            ),
            new VariantData(strtoupper(substr($names['pl'], 0, 3)) . '-' . $price, null, $price, $compareAtPrice, null, true),
        );
        $variant = $product->variants()->firstOrFail();

        if ($stock > 0) {
            $this->stock($variant, $stock);
        }

        return $product;
    }

    protected function stock(Variant $variant, int $quantity): void
    {
        $organization = $variant->organization_id === $this->shop->id ? $this->shop : Organization::query()->findOrFail($variant->organization_id);
        $this->app->make(StockMovements::class)->record($this->app->make(Warehouses::class)->default($organization), $variant, StockMovementType::Receipt, $quantity);
    }

    protected function featureValue(string $feature, string $value, bool $axis, ?string $color = null): FeatureValue
    {
        $record = Feature::query()->where('code', strtolower($feature))->first()
            ?? (new Feature())->forceFill(['name' => $feature, 'code' => strtolower($feature), 'organization_id' => $this->shop->id, 'is_variant_axis' => $axis, 'is_filterable' => true, 'json_i18n' => ['pl' => $feature]]);
        $record->save();
        $valueRecord = (new FeatureValue())->forceFill(['name' => $value, 'code' => strtolower($value), 'feature_id' => $record->id, 'color' => $color, 'json_i18n' => ['pl' => $value]]);
        $valueRecord->save();

        return $valueRecord;
    }
}
