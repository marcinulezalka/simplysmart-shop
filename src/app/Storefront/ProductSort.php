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

namespace Simplysmart\Shop\Storefront;

/**
 * Sortowanie listy produktów witryny (parametr `sort`): polecane (kolejność kartoteki — nazwa), cena rosnąco
 * i malejąco (najtańszy widoczny wariant), nowości (data dodania). Etykiety: `shop::storefront.sort.*`.
 */
enum ProductSort: string
{
    case Recommended = 'polecane';
    case PriceAscending = 'cena-rosnaco';
    case PriceDescending = 'cena-malejaco';
    case Newest = 'nowosci';

    public function label(): string
    {
        return text('shop::storefront.sort.' . $this->value);
    }
}
