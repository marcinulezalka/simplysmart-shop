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
 * Powód zwrotu (`shop_returns.reason`): odstąpienie od umowy bez podania przyczyny, uszkodzony towar, nie ten towar
 * albo inny (opis w uwagach). Etykiety: `shop::enums.return_reason.*`.
 */
enum ReturnReason: string
{
    case Withdrawal = 'withdrawal';
    case Damaged = 'damaged';
    case WrongItem = 'wrong_item';
    case Other = 'other';

    public function label(): string
    {
        return text('shop::enums.return_reason.' . $this->value);
    }
}
