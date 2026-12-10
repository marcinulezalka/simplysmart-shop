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

namespace Simplysmart\Shop\Support;

use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Contracts\CurrentOrganization;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Zones\ZoneDefinition;
use Simplysmart\Shop\Enums\ShopAdminPermission;
use Simplysmart\Shop\Models\ShopAdminAccount;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Kontekst żądania panelu `/admiro` (strefa `shop_admin`): strefa, zalogowane konto i organizacja, której katalog
 * panel pokazuje (Contracts\CurrentOrganization polygonu). Konto bez organizacji nie ma katalogu — ekrany danych
 * odpowiadają 403.
 */
final readonly class AdminContext
{
    public function __construct(
        private CurrentZone $zone,
        private CurrentAccount $account,
        private CurrentOrganization $organization,
    ) {}

    public function zone(): ZoneDefinition
    {
        return $this->zone->get();
    }

    public function account(): ShopAdminAccount
    {
        $account = $this->account->require();

        return $account instanceof ShopAdminAccount ? $account : throw new AccessDeniedHttpException();
    }

    public function organization(): Organization
    {
        return $this->organization->get() ?? throw new AccessDeniedHttpException();
    }

    /**
     * Konto ma uprawnienie strefy w bieżącej organizacji (role liczone przez polygon w kontekście organizacji).
     */
    public function can(ShopAdminPermission $permission): bool
    {
        return $this->account()->can($permission->value);
    }

    /**
     * Pełna nazwa trasy strefy z krótkiej (`catalog.categories.index` → `shop_admin.catalog.categories.index`).
     */
    public function route(string $name): string
    {
        return $this->zone()->routeName($name);
    }
}
