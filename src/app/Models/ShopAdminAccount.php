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
use Simplysmart\Shop\Providers\ShopAdminServiceProvider;

/**
 * Konto personelu panelu sklepu (strefa `shop_admin`, `/admiro`, tabela `shop_admin_accounts`), role spatie w guardzie
 * `shop_admin` (database/install/shop.json).
 */
final class ShopAdminAccount extends ZoneAccount
{
    public const string TABLE = ShopAdminServiceProvider::ZONE . '_accounts';

    protected $table = self::TABLE;

    protected string $guard_name = ShopAdminServiceProvider::ZONE;
}
