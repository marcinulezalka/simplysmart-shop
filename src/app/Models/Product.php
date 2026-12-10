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

namespace Simplysmart\Shop\Models;

use Illuminate\Database\Eloquent\Collection;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\DataModel;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\Relations\BelongsToOrganization;
use Simplysmart\Shop\Enums\ProductStatus;
use Simplysmart\Shop\Models\Relations\BelongsToCategory;
use Simplysmart\Shop\Models\Relations\BelongsToTaxRate;
use Simplysmart\Shop\Models\Relations\HasProductFeatureValues;
use Simplysmart\Shop\Models\Relations\HasProductImages;
use Simplysmart\Shop\Models\Relations\HasProductTranslations;
use Simplysmart\Shop\Models\Relations\HasVariants;
use Simplysmart\Shop\Models\Relations\InCategories;

/**
 * Kartoteka produktu w organizacji (`shop_products`): `name` to nazwa robocza panelu, treść witryny w tłumaczeniach
 * (`shop_product_translations`), stawka VAT ze słownika polygonu, kategoria główna (okruszki, adres kanoniczny) i
 * pozostałe kategorie (`shop_category_product`), wartości cech opisujących cały produkt, warianty z cenami i zdjęcia.
 * Pola dodatkowe — `json_attributes.custom` (Attributes\CustomAttributes polygonu). `status` to stan kartoteki
 * (Enums\ProductStatus), nie stan wiersza polygonu.
 *
 * @property int $organization_id
 * @property int $tax_rate_id
 * @property int|null $category_id
 * @property ProductStatus $status
 * @property-read Collection<int, ProductTranslation> $translations
 * @property-read Collection<int, Category> $categories
 * @property-read Category|null $category
 * @property-read \Simplysmart\Polygon\Models\Dictionaries\TaxRate|null $taxRate
 * @property-read Collection<int, FeatureValue> $featureValues
 * @property-read Collection<int, Variant> $variants
 * @property-read Collection<int, ProductImage> $images
 */
final class Product extends DataModel
{
    use BelongsToCategory;
    use BelongsToOrganization;
    use BelongsToTaxRate;
    use HasProductFeatureValues;
    use HasProductImages;
    use HasProductTranslations;
    use HasVariants;
    use InCategories;

    public const string TABLE = 'shop_products';

    public const string FOREIGN_KEY = 'product_id';

    public const string TAX_RATE_ID = 'tax_rate_id';

    /** Tabela łącząca produkt z kategoriami (poza główną też dodatkowe). */
    public const string CATEGORY_PIVOT = 'shop_category_product';

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [ColumnNames::STATUS => 'draft', ColumnNames::IS_ACTIVE => true];

    public function usesRecordStatus(): bool
    {
        return false;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            Organization::FOREIGN_KEY => 'integer',
            self::TAX_RATE_ID => 'integer',
            Category::FOREIGN_KEY => 'integer',
            ColumnNames::STATUS => ProductStatus::class,
        ];
    }
}
