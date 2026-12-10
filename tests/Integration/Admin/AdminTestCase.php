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

namespace Simplysmart\Shop\Tests\Integration\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Tests\Support\ZonePackageTestCase;

/**
 * Baza testów ekranów panelu `/admiro` (strefa `shop_admin`): role z pliku instalacji, organizacja sklepu i konto
 * zalogowane z PIN-em z rolą w tej organizacji.
 */
abstract class AdminTestCase extends ZonePackageTestCase
{
    use RefreshDatabase;

    protected Organization $organization;

    protected function zoneName(): string
    {
        return 'shop_admin';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->command('polygon:install')->assertSuccessful();
        $this->organization = $this->organization('Sklep testowy');
    }

    protected function signInWithRole(string $role, ?Organization $organization = null, string $email = 'ola@example.com'): void
    {
        $account = $this->zoneStaff($email, 'Ola Sklepowa', [($organization ?? $this->organization)->id => [$role]]);
        $this->signInCode($account);
        $this->post(route($this->zone()->routeName('auth.pin-setup.store')), ['pin' => self::PIN, 'pin_confirmation' => self::PIN]);
    }
}
