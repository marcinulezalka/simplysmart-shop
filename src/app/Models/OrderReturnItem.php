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
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pozycja zwrotu (`shop_return_items`): pozycja zamówienia, liczba zwracanych sztuk i kwota zwrotu brutto w groszach
 * (to, co klient zapłacił za te sztuki po rabacie).
 *
 * @property int $id
 * @property int $return_id
 * @property int $order_item_id
 * @property int $quantity
 * @property int $refund
 * @property-read OrderItem|null $orderItem
 */
final class OrderReturnItem extends Model
{
    public const string TABLE = 'shop_return_items';

    public const string ORDER_ITEM_ID = 'order_item_id';

    public const string QUANTITY = 'quantity';

    public const string REFUND = 'refund';

    protected $table = self::TABLE;

    /**
     * @return BelongsTo<OrderItem, $this>
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, self::ORDER_ITEM_ID);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            OrderReturn::FOREIGN_KEY => 'integer',
            self::ORDER_ITEM_ID => 'integer',
            self::QUANTITY => 'integer',
            self::REFUND => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
