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

namespace Simplysmart\Shop\Tests\Integration\Zones;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Tests\Support\ZonePackageTestCase;
use Simplysmart\Shop\Models\ShopAccount;
use Simplysmart\Shop\Models\ShopAdminAccount;

/**
 * Strefa klientów `shop`: obie strefy paczki rejestrują się obok siebie (osobne guardy i modele kont), ekrany logowania
 * mają motyw sklepu (Tailwind, Emerald & Ink), a klient loguje się kodem z e-maila i PIN-em i trafia na stronę konta.
 */
class ShopZoneTest extends ZonePackageTestCase
{
    use RefreshDatabase;

    public function test_the_package_registers_two_zones_with_separate_guards_and_accounts(): void
    {
        $zones = $this->app->make(ZoneRegistry::class);

        $this->assertSame(ShopAccount::class, $zones->get('shop')->accountModel());
        $this->assertSame(ShopAdminAccount::class, $zones->get('shop_admin')->accountModel());
        $this->assertNotNull(config('auth.guards.shop'));
        $this->assertNotNull(config('auth.guards.shop_admin'));
        $this->assertStringEndsWith('/sklep/signin', route('shop.auth.login'));
        $this->assertStringEndsWith('/admiro/signin', route('shop_admin.auth.login'));
    }

    public function test_the_login_screen_uses_the_shop_theme(): void
    {
        $this->get(route('shop.auth.login'))
            ->assertOk()
            ->assertViewIs('shop::auth.login')
            ->assertSee('/vendor/shop/build/', false)
            ->assertDontSee('/vendor/polygon/build/', false)
            ->assertSee(text('shop::auth.login_intro'));
    }

    public function test_a_customer_signs_in_with_an_email_code_and_pin_and_lands_on_the_account_page(): void
    {
        $account = $this->zoneAccount('klient@example.com', 'Kasia Klient');

        $this->signInCode($account);

        $this->followRedirects($this->post(route($this->zone()->routeName('auth.pin-setup.store')), ['pin' => self::PIN, 'pin_confirmation' => self::PIN]))
            ->assertOk()
            ->assertSee(text('shop::account.dashboard.title', ['name' => 'Kasia Klient']))
            ->assertSee(text('shop::layout.account.sign_out'))
            ->assertSee(route('shop.account.security'), false);
    }
}
