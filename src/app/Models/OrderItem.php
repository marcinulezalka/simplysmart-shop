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

use Illuminate\Database\Eloquent\Model;
use Simplysmart\Shop\Models\Relations\BelongsToVariant;

/**
 * Pozycja zamówienia (`shop_order_items`): kopia danych z chwili złożenia — nazwa produktu i wariantu, SKU, cena
 * jednostkowa brutto w groszach, stawka VAT w procentach (null — zwolniona), ilość i wartość. Wariant może później
 * zniknąć z katalogu (`variant_id` null), pozycja zostaje.
 *
 * @property int $id
 * @property int $order_id
 * @property int|null $variant_id
 * @property string $product_name
 * @property string|null $variant_name
 * @property string $sku
 * @property int $unit_price
 * @property string|null $tax_rate
 * @property int $quantity
 * @property int $total
 * @property-read Variant|null $variant
 */
final class OrderItem extends Model
{
    use BelongsToVariant;

    public const string TABLE = 'shop_order_items';

    public const string PRODUCT_NAME = 'product_name';

    public const string VARIANT_NAME = 'variant_name';

    public const string SKU = 'sku';

    public const string UNIT_PRICE = 'unit_price';

    public const string TAX_RATE = 'tax_rate';

    public const string QUANTITY = 'quantity';

    public const string TOTAL = 'total';

    protected $table = self::TABLE;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            Order::FOREIGN_KEY => 'integer',
            Variant::FOREIGN_KEY => 'integer',
            self::PRODUCT_NAME => 'string',
            self::VARIANT_NAME => 'string',
            self::SKU => 'string',
            self::UNIT_PRICE => 'integer',
            self::TAX_RATE => 'decimal:2',
            self::QUANTITY => 'integer',
            self::TOTAL => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
