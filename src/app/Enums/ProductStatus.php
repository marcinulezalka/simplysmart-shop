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

namespace Simplysmart\Shop\Enums;

/**
 * Stan kartoteki produktu (`shop_products.status`): szkic widać tylko w panelu, opublikowany — na witrynie (gdy
 * `is_active`), wycofany zostaje w historii zamówień, ale znika z katalogu. Etykiety: `shop::enums.product_status.*`.
 */
enum ProductStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';

    public function label(): string
    {
        return text('shop::enums.product_status.' . $this->value);
    }
}
