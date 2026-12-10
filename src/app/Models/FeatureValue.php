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
use Simplysmart\Shop\Models\Relations\BelongsToFeature;

/**
 * Wartość cechy (`shop_feature_values`, np. „XL”, „czarny”): nazwa w językach sklepu w `json_i18n`, kod unikalny
 * w cesze, opcjonalny kolor (`#rrggbb`) do próbnika na witrynie.
 *
 * @property int $feature_id
 * @property string $code
 * @property string|null $color
 * @property-read Feature|null $feature
 */
final class FeatureValue extends DataModel
{
    use BelongsToFeature;
    use HasI18n;

    public const string TABLE = 'shop_feature_values';

    public const string FOREIGN_KEY = 'feature_value_id';

    public const string COLOR = 'color';

    /** Tabela łącząca wartości opisujące cały produkt (cechy spoza osi wariantów). */
    public const string PRODUCT_PIVOT = 'shop_feature_value_product';

    /** Tabela łącząca wartości osi wariantów z wariantami. */
    public const string VARIANT_PIVOT = 'shop_feature_value_variant';

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_active' => true];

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
            Feature::FOREIGN_KEY => 'integer',
            CatalogColumns::CODE => 'string',
            self::COLOR => 'string',
        ];
    }
}
