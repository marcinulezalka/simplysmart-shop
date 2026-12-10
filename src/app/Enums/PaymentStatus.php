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
 * Stan płatności (`shop_payments.status`): rozpoczęta (klient jest na stronie operatora), opłacona, nieudana (operator
 * odmówił utworzenia), zwrócona (zwrot zlecony albo obciążenie zwrotne) i zwrot nieudany (do ręcznego zwrotu w panelu
 * operatora). Etykiety: `shop::enums.payment_status.*`.
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Refunded = 'refunded';
    case RefundFailed = 'refund_failed';

    public function label(): string
    {
        return text('shop::enums.payment_status.' . $this->value);
    }
}
