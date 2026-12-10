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
 * Rodzaj kodu rabatowego (`shop_discount_codes.type`): procent od wartości produktów, kwota brutto w groszach (nie
 * więcej niż wartość produktów) albo darmowa dostawa (koszt dostawy — od etapu 8). Etykiety: `shop::enums.discount_type.*`.
 */
enum DiscountType: string
{
    case Percent = 'percent';
    case Amount = 'amount';
    case FreeShipping = 'free_shipping';

    public function label(): string
    {
        return text('shop::enums.discount_type.' . $this->value);
    }
}
