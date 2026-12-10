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
 * Rezerwacja dostępnego stanu wariantu (`shop_stock_reservations`): ilość, posiadacz (klucz właściciela, np. token
 * koszyka z etapu 6 — magazyn nie zna koszyka) i termin wygaśnięcia; po nim rezerwacja przestaje blokować stan, a usuwa
 * ją `shop:reservations:prune`. Zapis tylko przez Inventory\Reservations.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $variant_id
 * @property int $quantity
 * @property string $holder
 * @property \Carbon\CarbonImmutable $expires_at
 */
final class StockReservation extends Model
{
    use BelongsToVariant;

    public const string TABLE = 'shop_stock_reservations';

    public const string QUANTITY = 'quantity';

    public const string HOLDER = 'holder';

    public const int HOLDER_MAX_LENGTH = 64;

    public const string EXPIRES_AT = 'expires_at';

    protected $table = self::TABLE;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'organization_id' => 'integer',
            Variant::FOREIGN_KEY => 'integer',
            self::QUANTITY => 'integer',
            self::HOLDER => 'string',
            self::EXPIRES_AT => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
