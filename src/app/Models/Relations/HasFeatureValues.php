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

use Illuminate\Database\Eloquent\Relations\HasMany;
use Simplysmart\Shop\Models\Feature;
use Simplysmart\Shop\Models\FeatureValue;

/**
 * Wartości cechy.
 */
trait HasFeatureValues
{
    /**
     * @return HasMany<FeatureValue, $this>
     */
    public function values(): HasMany
    {
        return $this->hasMany(FeatureValue::class, Feature::FOREIGN_KEY);
    }
}
