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
 * Produkty w kategorii (tabela `shop_category_product`, z produktami, dla których jest główna, włącznie).
 */
trait HasCategoryProducts
{
    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, Product::CATEGORY_PIVOT, Category::FOREIGN_KEY, Product::FOREIGN_KEY);
    }
}
