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

use Illuminate\Foundation\Testing\RefreshDatabase;
use Simplysmart\Polygon\Enums\TaxRateType;
use Simplysmart\Polygon\Models\Dictionaries\TaxRate;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Tests\Support\ZonePackageTestCase;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Models\Variant;

/**
 * Baza testów katalogu: organizacja sklepu, stawka VAT 23% i produkt z jednym wariantem.
 */
abstract class CatalogTestCase extends ZonePackageTestCase
{
    use RefreshDatabase;

    protected Organization $organization;

    protected TaxRate $taxRate;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organization = $this->organization('Sklep testowy');
        $this->taxRate = (new TaxRate())->forceFill(['name' => '23%', 'type' => TaxRateType::Standard, 'rate' => 23, 'valid_from' => '2011-01-01']);
        $this->taxRate->save();
    }

    protected function product(string $name = 'Sukienka lniana'): Product
    {
        $product = (new Product())->forceFill([
            'name' => $name,
            Organization::FOREIGN_KEY => $this->organization->id,
            Product::TAX_RATE_ID => $this->taxRate->id,
        ]);
        $product->save();

        return $product;
    }

    protected function variant(Product $product, string $sku = 'SUK-001'): Variant
    {
        $variant = (new Variant())->forceFill([
            'name' => $sku,
            Product::FOREIGN_KEY => $product->id,
            Organization::FOREIGN_KEY => $this->organization->id,
            Variant::SKU => $sku,
            'is_default' => true,
        ]);
        $variant->save();

        return $variant;
    }
}
