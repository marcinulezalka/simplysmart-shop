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

namespace Simplysmart\Shop\Models\Relations;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Simplysmart\Shop\Models\FeatureValue;
use Simplysmart\Shop\Models\Variant;

/**
 * Wartości osi wariantów (rozmiar, kolor; tabela `shop_feature_value_variant`).
 */
trait HasVariantFeatureValues
{
    /**
     * @return BelongsToMany<FeatureValue, $this>
     */
    public function featureValues(): BelongsToMany
    {
        return $this->belongsToMany(FeatureValue::class, FeatureValue::VARIANT_PIVOT, Variant::FOREIGN_KEY, FeatureValue::FOREIGN_KEY);
    }
}
