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
use Simplysmart\Shop\Customers\CurrentCustomer;
use Simplysmart\Shop\Queries\OrderList;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Zamówienia w panelu klienta (etap 6): lista zamówień konta (numer, data, stan, kwota) i karta zamówienia z pozycjami,
 * kwotami i adresami. Zamówienia złożone jako gość (bez konta) tu nie trafiają.
 */
final readonly class OrderController
{
    public const string INDEX = 'shop.orders.index';

    public const string SHOW = 'shop.orders.show';

    public function __construct(
        private CurrentCustomer $customer,
        private OrderList $orders,
        private ViewFactory $views,
    ) {}

    public function index(): View
    {
        return $this->views->make('shop::account.orders', ['orders' => $this->orders->forCustomer($this->customer->get())]);
    }

    public function show(string $order): View
    {
        $record = $this->orders->findForCustomer($this->customer->get(), $order) ?? throw new NotFoundHttpException();

        return $this->views->make('shop::account.order', ['order' => $record]);
    }
}
