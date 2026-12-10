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

namespace Simplysmart\Shop\Http\Controllers\Account;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Simplysmart\Shop\Customers\AddressBook;
use Simplysmart\Shop\Customers\CurrentCustomer;
use Simplysmart\Shop\Queries\OrderList;

/**
 * Pulpit konta klienta (`shop.dashboard`, cel po logowaniu): dane konta, adresy domyślne i ostatnie zamówienia
 * z odnośnikami do profilu, adresów i zamówień.
 */
final readonly class DashboardController
{
    public function __construct(
        private CurrentCustomer $customer,
        private ViewFactory $views,
    ) {}

    public function __invoke(AddressBook $addresses, OrderList $orders): View
    {
        $account = $this->customer->get();
        $all = $addresses->all($account);

        return $this->views->make('shop::account.dashboard', [
            'account' => $account,
            'shipping' => $all->firstWhere('is_shipping_default', true),
            'billing' => $all->firstWhere('is_billing_default', true),
            'addressCount' => $all->count(),
            'orders' => $orders->forCustomer($account),
        ]);
    }
}
