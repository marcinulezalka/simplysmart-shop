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
 * Pozycja koszyka (`shop_cart_items`): wariant i ilość (jedna pozycja na wariant). Cena nie jest zapisana — koszyk
 * pokazuje bieżącą cenę wariantu, a zamówienie zapisuje cenę z chwili złożenia.
 *
 * @property int $id
 * @property int $cart_id
 * @property int $variant_id
 * @property int $quantity
 * @property-read Variant|null $variant
 */
final class CartItem extends Model
{
    use BelongsToVariant;

    public const string TABLE = 'shop_cart_items';

    public const string QUANTITY = 'quantity';

    /** Najwięcej sztuk jednego wariantu w koszyku. */
    public const int MAX_QUANTITY = 99;

    protected $table = self::TABLE;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            Cart::FOREIGN_KEY => 'integer',
            Variant::FOREIGN_KEY => 'integer',
            self::QUANTITY => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
