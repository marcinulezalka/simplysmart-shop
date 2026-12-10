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
use Simplysmart\Polygon\Auth\SignIn\SignInFlowNavigator;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Shop\Customers\LegalLinks;
use Simplysmart\Shop\Customers\RegisterCustomer;
use Simplysmart\Shop\Http\Requests\Account\RegisterRequest;

/**
 * Rejestracja klienta (`shop.register`, trasa publiczna strefy): formularz z imieniem i nazwiskiem, e-mailem i zgodą,
 * a po wysłaniu — ten sam następny krok co logowanie (kod z e-maila, potem PIN; Customers\RegisterCustomer).
 */
final readonly class RegistrationController
{
    public const string CREATE = 'register';

    public function __construct(
        private CurrentZone $zone,
        private ViewFactory $views,
    ) {}

    public function create(LegalLinks $links): View
    {
        return $this->views->make('shop::auth.register', [
            'zone' => $this->zone->get(),
            'termsUrl' => $links->terms(),
            'privacyUrl' => $links->privacy(),
        ]);
    }

    public function store(RegisterRequest $request, RegisterCustomer $register, SignInFlowNavigator $navigator): RedirectResponse
    {
        $register->handle($request->customerName(), $request->email(), $request);

        return $navigator->continue($request);
    }
}
