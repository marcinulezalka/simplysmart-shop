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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Koszyk witryny (`shop_carts`): losowy `token` w sesji strefy `shop` (gość) albo konto klienta (zalogowany wraca do
 * swojego koszyka), organizacja sklepu i wpisany kod rabatowy. Pozycje rezerwują stan pod kluczem holder() (magazyn
 * zna tylko klucz). Zapis tylko przez Cart\ShoppingCart; porzucone usuwa `shop:carts:prune`.
 *
 * @property int $id
 * @property string $token
 * @property int $organization_id
 * @property int|null $shop_account_id
 * @property int|null $discount_code_id
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property-read Collection<int, CartItem> $items
 * @property-read DiscountCode|null $discountCode
 */
final class Cart extends Model
{
    public const string TABLE = 'shop_carts';

    public const string FOREIGN_KEY = 'cart_id';

    public const string TOKEN = 'token';

    public const int TOKEN_LENGTH = 40;

    /** Przedrostek klucza rezerwacji stanu (`cart:<id>`). */
    public const string HOLDER_PREFIX = 'cart:';

    protected $table = self::TABLE;

    public function holder(): string
    {
        return self::HOLDER_PREFIX . $this->id;
    }

    /**
     * @return HasMany<CartItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class, self::FOREIGN_KEY);
    }

    /**
     * @return BelongsTo<DiscountCode, $this>
     */
    public function discountCode(): BelongsTo
    {
        return $this->belongsTo(DiscountCode::class, DiscountCode::FOREIGN_KEY);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            self::TOKEN => 'string',
            'organization_id' => 'integer',
            ShopAccount::FOREIGN_KEY => 'integer',
            DiscountCode::FOREIGN_KEY => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
