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
use Illuminate\Database\Eloquent\Relations\HasMany;
use Simplysmart\Polygon\Models\Concerns\HasI18n;
use Simplysmart\Polygon\Models\DataModel;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\Relations\BelongsToOrganization;
use Simplysmart\Shop\Enums\ShippingCarrier;

/**
 * Metoda dostawy organizacji (`shop_shipping_methods`): nazwa na witrynie w językach sklepu (`json_i18n`; `name` —
 * nazwa robocza), przewoźnik i jego usługa (Polkurier — kod przewoźnika, Apaczka — `service_id`), wybór punktu odbioru
 * na mapie InPost, pobranie z dopłatą, darmowa dostawa od wartości produktów, domyślna paczka (wymiary w cm, szablon
 * paczkomatu). Ceny per kraj i waga: `shop_shipping_rates`.
 *
 * @property int $organization_id
 * @property ShippingCarrier $carrier
 * @property string|null $carrier_service
 * @property bool $requires_point
 * @property bool $cod_allowed
 * @property int $cod_fee
 * @property int|null $free_from
 * @property int|null $parcel_length
 * @property int|null $parcel_width
 * @property int|null $parcel_height
 * @property string|null $parcel_template
 * @property-read Collection<int, ShippingRate> $rates
 */
final class ShippingMethod extends DataModel
{
    use BelongsToOrganization;
    use HasI18n;

    public const string TABLE = 'shop_shipping_methods';

    public const string FOREIGN_KEY = 'shipping_method_id';

    public const string CARRIER = 'carrier';

    public const string CARRIER_SERVICE = 'carrier_service';

    public const int CARRIER_SERVICE_MAX_LENGTH = 64;

    /** Klient wybiera punkt odbioru (paczkomat) na mapie InPost. */
    public const string REQUIRES_POINT = 'requires_point';

    public const string COD_ALLOWED = 'cod_allowed';

    /** Dopłata za pobranie brutto w groszach. */
    public const string COD_FEE = 'cod_fee';

    /** Darmowa dostawa od wartości produktów brutto w groszach; null — bez progu. */
    public const string FREE_FROM = 'free_from';

    public const string PARCEL_LENGTH = 'parcel_length';

    public const string PARCEL_WIDTH = 'parcel_width';

    public const string PARCEL_HEIGHT = 'parcel_height';

    /** Szablon paczki paczkomatu InPost (`small`, `medium`, `large`). */
    public const string PARCEL_TEMPLATE = 'parcel_template';

    /** @var list<string> */
    public const array PARCEL_TEMPLATES = ['small', 'medium', 'large'];

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_active' => true, self::CARRIER => 'manual', self::REQUIRES_POINT => false, self::COD_ALLOWED => false, self::COD_FEE => 0];

    public function translationFallback(): string
    {
        return $this->name;
    }

    /**
     * @return HasMany<ShippingRate, $this>
     */
    public function rates(): HasMany
    {
        return $this->hasMany(ShippingRate::class, self::FOREIGN_KEY);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            Organization::FOREIGN_KEY => 'integer',
            self::CARRIER => ShippingCarrier::class,
            self::CARRIER_SERVICE => 'string',
            self::REQUIRES_POINT => 'boolean',
            self::COD_ALLOWED => 'boolean',
            self::COD_FEE => 'integer',
            self::FREE_FROM => 'integer',
            self::PARCEL_LENGTH => 'integer',
            self::PARCEL_WIDTH => 'integer',
            self::PARCEL_HEIGHT => 'integer',
            self::PARCEL_TEMPLATE => 'string',
        ];
    }
}
