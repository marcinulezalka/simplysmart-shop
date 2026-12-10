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
 * Stan zwrotu (`shop_returns.status`): zgłoszony przez klienta, przyjęty (klient odsyła towar), towar dotarł (stan
 * wrócił do magazynu), pieniądze zwrócone (zwrot w Tpay albo przelewem, korekta faktury) i odrzucony. Etykiety:
 * `shop::enums.return_status.*`.
 */
enum ReturnStatus: string
{
    case Requested = 'requested';
    case Accepted = 'accepted';
    case Received = 'received';
    case Refunded = 'refunded';
    case Rejected = 'rejected';

    public function label(): string
    {
        return text('shop::enums.return_status.' . $this->value);
    }

    /** Zwrot liczy się do zwróconych sztuk (nie jest odrzucony). */
    public function counts(): bool
    {
        return $this !== self::Rejected;
    }
}
