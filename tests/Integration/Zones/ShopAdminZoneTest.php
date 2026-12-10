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
use Simplysmart\Polygon\Tests\Support\ZonePackageTestCase;
use Spatie\Permission\Models\Role;

/**
 * Strefa panelu `shop_admin` (`/admiro`): logowanie personelu, rozdział sesji od strefy klientów, wygląd Material
 * Design 3 panelu polygonu (bez Tailwinda strefy `shop`) i role z pliku instalacji paczki.
 */
class ShopAdminZoneTest extends ZonePackageTestCase
{
    use RefreshDatabase;

    protected function zoneName(): string
    {
        return 'shop_admin';
    }

    public function test_staff_signs_in_and_lands_on_the_panel_dashboard(): void
    {
        $account = $this->zoneAccount('obsluga@example.com', 'Olga Obsługa');

        $this->signInCode($account);

        $this->followRedirects($this->post(route($this->zone()->routeName('auth.pin-setup.store')), ['pin' => self::PIN, 'pin_confirmation' => self::PIN]))
            ->assertOk()
            ->assertSee(text('shop::layout.admin.title'));
    }

    public function test_the_panel_uses_polygons_material_design_without_the_shop_tailwind_theme(): void
    {
        $account = $this->zoneAccount('obsluga@example.com', 'Olga Obsługa');
        $this->signInCode($account);
        $this->post(route($this->zone()->routeName('auth.pin-setup.store')), ['pin' => self::PIN, 'pin_confirmation' => self::PIN]);

        $this->get(route('shop_admin.dashboard'))
            ->assertOk()
            ->assertSee('<body class="pg-body pg-panel">', false)
            ->assertSee('/vendor/polygon/build/', false)
            ->assertDontSee('/vendor/shop/build/', false)
            ->assertSee('class="pg-panel__nav pg-nav-drawer"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee(text('shop::admin.sections.dashboard.label'));
    }

    public function test_the_panel_login_screen_stays_on_polygons_material_design(): void
    {
        $this->get(route('shop_admin.auth.login'))
            ->assertOk()
            ->assertViewIs('polygon::auth.login')
            ->assertDontSee('/vendor/shop/build/', false);
    }

    public function test_a_guest_entering_the_panel_is_sent_to_the_login_screen(): void
    {
        $this->get('/admiro')->assertRedirect(route('shop_admin.auth.login'));
    }

    public function test_the_install_file_creates_the_panel_roles(): void
    {
        $this->command('polygon:install')->assertSuccessful();

        foreach (['owner', 'manager', 'sales', 'warehouse', 'content', 'support'] as $role) {
            $this->assertTrue(Role::query()->where('name', $role)->where('guard_name', 'shop_admin')->exists(), $role);
        }
    }
}
