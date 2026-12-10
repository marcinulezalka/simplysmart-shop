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

use Simplysmart\Polygon\Models\Concerns\HasI18n;
use Simplysmart\Polygon\Models\DataModel;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\Relations\BelongsToOrganization;
use Simplysmart\Shop\Models\Relations\HasFeatureValues;

/**
 * Cecha produktu w organizacji (`shop_features`, np. rozmiar, kolor, materiał) z listą wartości: nazwa w językach
 * sklepu w `json_i18n`, kod unikalny w organizacji. `is_filterable` — filtr listy kategorii na witrynie,
 * `is_variant_axis` — wartości rozróżniają warianty produktu (rozmiar, kolor), inaczej opisują cały produkt.
 *
 * @property int $organization_id
 * @property string $code
 * @property bool $is_filterable
 * @property bool $is_variant_axis
 * @property-read \Illuminate\Database\Eloquent\Collection<int, FeatureValue> $values
 */
final class Feature extends DataModel
{
    use BelongsToOrganization;
    use HasFeatureValues;
    use HasI18n;

    public const string TABLE = 'shop_features';

    public const string FOREIGN_KEY = 'feature_id';

    public const string IS_FILTERABLE = 'is_filterable';

    public const string IS_VARIANT_AXIS = 'is_variant_axis';

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_active' => true, self::IS_FILTERABLE => false, self::IS_VARIANT_AXIS => false];

    public function translationFallback(): string
    {
        return $this->name;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            Organization::FOREIGN_KEY => 'integer',
            CatalogColumns::CODE => 'string',
            self::IS_FILTERABLE => 'boolean',
            self::IS_VARIANT_AXIS => 'boolean',
        ];
    }
}
