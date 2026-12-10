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

namespace Simplysmart\Shop\Tests\Integration\Account;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Simplysmart\Polygon\Models\Dictionaries\Country;
use Simplysmart\Polygon\Tests\Support\ZonePackageTestCase;

/**
 * Baza testów panelu klienta (strefa `shop`): kraje adresów (Polska domyślna, Niemcy) w słowniku polygonu.
 */
abstract class AccountTestCase extends ZonePackageTestCase
{
    use RefreshDatabase;

    protected Country $poland;

    protected Country $germany;

    protected function zoneName(): string
    {
        return 'shop';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->poland = (new Country())->forceFill(['name' => 'Polska', 'alpha_code_2' => 'PL', 'is_default' => true, 'is_active' => true]);
        $this->poland->save();
        $this->germany = (new Country())->forceFill(['name' => 'Niemcy', 'alpha_code_2' => 'DE', 'is_active' => true]);
        $this->germany->save();
        config(['polygon.country' => 'PL']);
    }
}
