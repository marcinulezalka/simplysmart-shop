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

/**
 * Licznik numerów zamówień organizacji w roku (`shop_order_counters`): ostatni nadany numer. Zapis tylko przez
 * Orders\OrderNumbers pod blokadą wiersza.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $year
 * @property int $last_number
 */
final class OrderCounter extends Model
{
    public const string TABLE = 'shop_order_counters';

    public const string YEAR = 'year';

    public const string LAST_NUMBER = 'last_number';

    protected $table = self::TABLE;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'organization_id' => 'integer',
            self::YEAR => 'integer',
            self::LAST_NUMBER => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
