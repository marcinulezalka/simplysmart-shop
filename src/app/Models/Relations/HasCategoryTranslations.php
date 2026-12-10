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
use Simplysmart\Shop\Models\Category;
use Simplysmart\Shop\Models\CategoryTranslation;

/**
 * Treść kategorii w językach sklepu.
 */
trait HasCategoryTranslations
{
    /**
     * @return HasMany<CategoryTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(CategoryTranslation::class, Category::FOREIGN_KEY);
    }
}
