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
use Simplysmart\Polygon\Models\DataModel;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\Relations\BelongsToProduct;
use Simplysmart\Shop\Models\Relations\HasVariantFeatureValues;
use Simplysmart\Shop\Models\Relations\HasVariantPrices;

/**
 * Wariant produktu (`shop_variants`) — jednostka sprzedaży i magazynu: SKU unikalne w organizacji, EAN, cena brutto
 * i cena przed obniżką w groszach (przekreślona na witrynie; wtedy obok najniższa cena z 30 dni z okresów
 * `shop_variant_prices`), waga w gramach, wartości osi wariantów (rozmiar, kolor). Produkt bez osi ma jeden wariant
 * domyślny (`is_default`). `name` to etykieta wariantu („M / czarny”). Cenę zmienia tylko Catalog\VariantPricing.
 *
 * @property int $product_id
 * @property int $organization_id
 * @property string $sku
 * @property string|null $ean
 * @property int $price
 * @property int|null $compare_at_price
 * @property int|null $weight
 * @property bool $allow_backorder
 * @property int|null $safety_stock
 * @property-read Product|null $product
 * @property-read Collection<int, FeatureValue> $featureValues
 */
final class Variant extends DataModel
{
    use BelongsToProduct;
    use HasVariantFeatureValues;
    use HasVariantPrices;

    public const string TABLE = 'shop_variants';

    public const string FOREIGN_KEY = 'variant_id';

    public const string SKU = 'sku';

    public const int SKU_MAX_LENGTH = 64;

    public const string EAN = 'ean';

    public const int EAN_MAX_LENGTH = 14;

    /** Cena przed obniżką brutto w groszach; null — produkt nie jest w promocji. */
    public const string COMPARE_AT_PRICE = 'compare_at_price';

    /** Waga w gramach (dostawy, etap 8). */
    public const string WEIGHT = 'weight';

    /** Sprzedaż bez dostępnego stanu (towar na zamówienie) — rezerwacja i witryna nie sprawdzają stanu. */
    public const string ALLOW_BACKORDER = 'allow_backorder';

    /** Bufor bezpieczeństwa w sztukach: tyle stanu nie trafia do dostępności witryny; null — wartość z `shop.inventory.safety_stock`. */
    public const string SAFETY_STOCK = 'safety_stock';

    public const int SAFETY_STOCK_MAX = 100_000;

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_active' => true, CatalogColumns::PRICE => 0, self::ALLOW_BACKORDER => false];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            Product::FOREIGN_KEY => 'integer',
            Organization::FOREIGN_KEY => 'integer',
            self::SKU => 'string',
            self::EAN => 'string',
            CatalogColumns::PRICE => 'integer',
            self::COMPARE_AT_PRICE => 'integer',
            self::WEIGHT => 'integer',
            self::ALLOW_BACKORDER => 'boolean',
            self::SAFETY_STOCK => 'integer',
        ];
    }
}
