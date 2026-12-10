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
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Shop\Customers\CurrentCustomer;
use Simplysmart\Shop\Http\Requests\Account\ProfileRequest;
use Simplysmart\Shop\Models\ShopAccount;

/**
 * Profil klienta (`shop.profile.*`): imię i nazwisko, telefon; e-mail tylko do odczytu (to login konta).
 */
final readonly class ProfileController
{
    public const string EDIT = 'shop.profile.edit';

    public function __construct(
        private CurrentCustomer $customer,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function edit(): View
    {
        return $this->views->make('shop::account.profile', ['account' => $this->customer->get()]);
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        $this->customer->get()->forceFill([
            ColumnNames::NAME => $request->customerName(),
            ShopAccount::PHONE => $request->phone(),
        ])->save();

        return $this->redirect->route(self::EDIT)->with(StatusMessage::KEY, text('shop::account.profile.saved'));
    }
}
