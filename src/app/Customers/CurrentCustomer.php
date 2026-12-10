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

namespace Simplysmart\Shop\Customers;

use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Shop\Models\ShopAccount;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Zalogowany klient strefy `shop` (ekrany panelu klienta za logowaniem strefy).
 */
final readonly class CurrentCustomer
{
    public function __construct(private CurrentAccount $account) {}

    public function get(): ShopAccount
    {
        $account = $this->account->require();

        return $account instanceof ShopAccount ? $account : throw new AccessDeniedHttpException();
    }
}
