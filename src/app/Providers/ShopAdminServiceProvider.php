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

namespace Simplysmart\Shop\Providers;

use Illuminate\Config\Repository;
use Simplysmart\Polygon\Zones\ZoneServiceProvider;

/**
 * Strefa panelu sklepu `shop_admin` (slug `admiro`, config `shop.admin_zone` scalany przez Providers\ShopServiceProvider):
 * konta personelu `shop_admin_accounts`, guard `shop_admin`, trasy z `routes/admin/`. Druga strefa tej samej paczki —
 * osobny guard, ciasteczko sesji i grupa middleware, więc konto klienta jest gościem w panelu i odwrotnie.
 */
final class ShopAdminServiceProvider extends ZoneServiceProvider
{
    public const string ZONE = 'shop_admin';

    protected function routeNamePrefix(): string
    {
        return self::ZONE;
    }

    protected function zoneConfig(): array
    {
        return $this->app->make(Repository::class)->array(ShopServiceProvider::ZONE . '.admin_zone', []);
    }

    protected function routesPath(): string
    {
        return ShopServiceProvider::ROOT . '/routes/admin';
    }
}
