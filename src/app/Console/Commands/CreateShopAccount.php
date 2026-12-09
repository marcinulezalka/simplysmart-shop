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

namespace Simplysmart\Shop\Console\Commands;

use Simplysmart\Polygon\Console\Commands\CreateZoneAccountCommand;
use Simplysmart\Shop\Providers\ShopServiceProvider;

/**
 * Zakłada konto klienta sklepu: `shop:account:create {email} {name} [--role=*] [--skip-existing]`.
 */
final class CreateShopAccount extends CreateZoneAccountCommand
{
    protected $name = 'shop:account:create';

    protected $description = 'Zakłada konto klienta sklepu (strefa shop)';

    protected function zoneName(): string
    {
        return ShopServiceProvider::ZONE;
    }
}
