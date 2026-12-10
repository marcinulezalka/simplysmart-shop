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

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Simplysmart\Polygon\Auth\CreateZoneAccount;
use Simplysmart\Polygon\Auth\EmailAddress;
use Simplysmart\Polygon\Auth\SignIn\StartSignIn;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\Queries\Accounts\ZoneAccounts;
use Simplysmart\Polygon\Security\Honeypot\FormHoneypot;
use Simplysmart\Shop\Models\ShopAccount;

/**
 * Rejestracja klienta strefy `shop`: nowy adres dostaje konto (imię i nazwisko, czas akceptacji regulaminu), a potem —
 * dla każdego adresu — rusza zwykłe logowanie polygonu (Auth\SignIn\StartSignIn: kod z e-maila, potem ustawienie PIN-u).
 * Zajęty adres nie zmienia konta i dostaje ten sam następny krok, więc formularz nie zdradza, czy konto istnieje. Bot
 * złapany pułapką formularza nie zakłada konta (StartSignIn pokazuje mu ten sam krok bez wysyłki kodu).
 */
final readonly class RegisterCustomer
{
    public function __construct(
        private CurrentZone $zone,
        private ZoneAccounts $accounts,
        private CreateZoneAccount $create,
        private StartSignIn $start,
        private FormHoneypot $honeypot,
    ) {}

    /**
     * @throws ValidationException gdy limit próśb o kod jest wyczerpany
     */
    public function handle(string $name, string $email, Request $request): void
    {
        $email = EmailAddress::normalize($email);
        $zone = $this->zone->get();

        if (! $this->honeypot->isBot($request) && $this->accounts->findByEmail($zone, $email) === null) {
            $account = $this->create->handle($zone, $name, $email);
            $account->forceFill([ShopAccount::TERMS_ACCEPTED_AT => Carbon::now()])->save();
        }

        $this->start->handle($email, $request);
    }
}
