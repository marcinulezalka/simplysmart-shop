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
use Simplysmart\Polygon\Models\Dictionaries\Country;

/**
 * Cena metody dostawy w kraju (`shop_shipping_rates`): próg wagowy (paczka do `max_weight` gramów; null — bez górnej
 * granicy) i cena brutto w groszach. Dla wagi paczki liczy się najniższy próg, który ją mieści.
 *
 * @property int $id
 * @property int $shipping_method_id
 * @property int $country_id
 * @property int|null $max_weight
 * @property int $price
 * @property-read Country|null $country
 */
final class ShippingRate extends Model
{
    public const string TABLE = 'shop_shipping_rates';

    public const string COUNTRY_ID = 'country_id';

    /** Górna granica wagi w gramach; null — bez granicy. */
    public const string MAX_WEIGHT = 'max_weight';

    public const string PRICE = 'price';

    protected $table = self::TABLE;

    /**
     * @return BelongsTo<Country, $this>
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, self::COUNTRY_ID);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            ShippingMethod::FOREIGN_KEY => 'integer',
            self::COUNTRY_ID => 'integer',
            self::MAX_WEIGHT => 'integer',
            self::PRICE => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
