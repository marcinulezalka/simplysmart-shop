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
use Simplysmart\Shop\Models\Relations\BelongsToWarehouse;

/**
 * Stan wariantu w magazynie (`shop_stock_levels`, wiersz na parę magazyn–wariant): ilość fizyczna w sztukach.
 * Zmienia ją wyłącznie Inventory\StockMovements, zapisując ruch z tą samą różnicą — stan to suma ruchów.
 *
 * @property int $id
 * @property int $warehouse_id
 * @property int $variant_id
 * @property int $quantity
 */
final class StockLevel extends Model
{
    use BelongsToVariant;
    use BelongsToWarehouse;

    public const string TABLE = 'shop_stock_levels';

    public const string QUANTITY = 'quantity';

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [self::QUANTITY => 0];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            Warehouse::FOREIGN_KEY => 'integer',
            Variant::FOREIGN_KEY => 'integer',
            self::QUANTITY => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
