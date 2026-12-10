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
use Simplysmart\Shop\Models\Category;
use Simplysmart\Shop\Models\Product;

/**
 * Wszystkie kategorie produktu (tabela `shop_category_product`, z główną włącznie).
 */
trait InCategories
{
    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, Product::CATEGORY_PIVOT, Product::FOREIGN_KEY, Category::FOREIGN_KEY)->withPivot('sort_order');
    }
}
