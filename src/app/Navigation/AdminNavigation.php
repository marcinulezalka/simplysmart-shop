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

namespace Simplysmart\Shop\Navigation;

use Illuminate\Http\Request;
use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\Navigation\NavigationItem;
use Simplysmart\Polygon\Navigation\VisibleNavigationItem;
use Simplysmart\Polygon\Navigation\ZoneNavigation;

/**
 * Szuflada nawigacji panelu `/admiro` (strefa `shop_admin`, layout `shop::admin.layouts.panel`): sekcje panelu sklepu
 * przefiltrowane przez Navigation\ZoneNavigation polygonu (trasa istnieje i konto może ją otworzyć według uprawnień
 * z middleware trasy), pogrupowane w kolejności listy. Nowa sekcja: pozycja w items() z trasą strefy, ikoną
 * `<x-polygon::icon>` i tekstami `shop::admin.*`.
 */
final readonly class AdminNavigation
{
    /** Trasa pulpitu panelu (cel po zalogowaniu). */
    public const string DASHBOARD = 'dashboard';

    public function __construct(
        private CurrentZone $zone,
        private CurrentAccount $account,
        private ZoneNavigation $navigation,
    ) {}

    /**
     * Wszystkie sekcje panelu w kolejności szuflady.
     *
     * @return list<NavigationItem>
     */
    public function items(): array
    {
        return [
            new NavigationItem(
                self::DASHBOARD,
                text('shop::admin.sections.dashboard.label'),
                'dashboard',
                text('shop::admin.groups.overview'),
                text('shop::admin.sections.dashboard.description'),
            ),
        ];
    }

    /**
     * Sekcje, które bieżące konto może otworzyć, pogrupowane etykietą grupy.
     *
     * @return array<string, list<VisibleNavigationItem>>
     */
    public function groups(Request $request): array
    {
        $groups = [];

        foreach ($this->navigation->visible($this->zone->get(), $this->account->require(), $this->items(), $request) as $section) {
            $groups[$section->item->group][] = $section;
        }

        return $groups;
    }
}
