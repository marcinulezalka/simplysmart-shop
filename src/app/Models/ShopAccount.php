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

namespace Simplysmart\Shop\Models;

use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Shop\Providers\ShopServiceProvider;

/**
 * Konto klienta sklepu (strefa `shop`, tabela `shop_accounts`): logowanie kodem z e-maila i PIN-em, bez hasła.
 */
final class ShopAccount extends ZoneAccount
{
    public const string TABLE = ShopServiceProvider::ZONE . '_accounts';

    protected $table = self::TABLE;

    protected string $guard_name = ShopServiceProvider::ZONE;
}
