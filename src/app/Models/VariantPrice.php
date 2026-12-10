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
 * Okres ceny wariantu (`shop_variant_prices`): cena brutto w groszach obowiązująca od `starts_at` do `ends_at`
 * (bieżąca — bez końca). Zapis tylko przez Catalog\VariantPricing (zmiana ceny zamyka bieżący okres i otwiera nowy);
 * z okresów liczy najniższą cenę z 30 dni przed obniżką Queries\LowestRecentPrice (dyrektywa Omnibus).
 *
 * @property int $id
 * @property int $variant_id
 * @property int $price
 * @property \Carbon\CarbonImmutable $starts_at
 * @property \Carbon\CarbonImmutable|null $ends_at
 */
final class VariantPrice extends Model
{
    use BelongsToVariant;

    public const string TABLE = 'shop_variant_prices';

    public const string STARTS_AT = 'starts_at';

    public const string ENDS_AT = 'ends_at';

    protected $table = self::TABLE;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            Variant::FOREIGN_KEY => 'integer',
            CatalogColumns::PRICE => 'integer',
            self::STARTS_AT => 'immutable_datetime',
            self::ENDS_AT => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
