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
use Simplysmart\Shop\Http\Controllers\Admin\CategoryController;
use Simplysmart\Shop\Http\Controllers\Admin\DiscountCodeController;
use Simplysmart\Shop\Http\Controllers\Admin\FeatureController;
use Simplysmart\Shop\Http\Controllers\Admin\FooterController;
use Simplysmart\Shop\Http\Controllers\Admin\NewsletterController;
use Simplysmart\Shop\Http\Controllers\Admin\OrderController;
use Simplysmart\Shop\Http\Controllers\Admin\PageController;
use Simplysmart\Shop\Http\Controllers\Admin\ProductController;
use Simplysmart\Shop\Http\Controllers\Admin\ReturnController;
use Simplysmart\Shop\Http\Controllers\Admin\ShippingMethodController;
use Simplysmart\Shop\Http\Controllers\Admin\StockController;
use Simplysmart\Shop\Http\Controllers\Admin\WarehouseController;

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

    /** Sekcje sprzedaży (etap 6). */
    private const array SALES = [
        OrderController::INDEX => ['orders', 'inbox'],
        ReturnController::INDEX => ['returns', 'undo'],
        DiscountCodeController::INDEX => ['discount_codes', 'invoice'],
        ShippingMethodController::INDEX => ['shipping_methods', 'globe'],
        NewsletterController::CAMPAIGNS => ['newsletter_campaigns', 'publish'],
        NewsletterController::SUBSCRIBERS => ['newsletter_subscribers', 'users'],
    ];

    /** Sekcje katalogu: krótka nazwa trasy → klucz tekstów `shop::admin.sections.*` i ikona panelu polygonu. */
    private const array CATALOG = [
        ProductController::INDEX => ['products', 'clipboard'],
        CategoryController::INDEX => ['categories', 'list-bulleted'],
        FeatureController::INDEX => ['features', 'grid'],
    ];

    private const array INVENTORY = [
        StockController::INDEX => ['stock', 'activity'],
        WarehouseController::INDEX => ['warehouses', 'building'],
    ];

    private const array WEBSITE = [
        PageController::INDEX => ['pages', 'document'],
        FooterController::INDEX => ['footer', 'menu'],
    ];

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
        $items = [
            new NavigationItem(
                self::DASHBOARD,
                text('shop::admin.sections.dashboard.label'),
                'dashboard',
                text('shop::admin.groups.overview'),
                text('shop::admin.sections.dashboard.description'),
            ),
        ];

        foreach (['sales' => self::SALES, 'catalog' => self::CATALOG, 'inventory' => self::INVENTORY, 'website' => self::WEBSITE] as $group => $sections) {
            foreach ($sections as $route => [$key, $icon]) {
                $items[] = new NavigationItem(
                    $route,
                    text("shop::admin.sections.{$key}.label"),
                    $icon,
                    text("shop::admin.groups.{$group}"),
                    text("shop::admin.sections.{$key}.description"),
                );
            }
        }

        return $items;
    }

    /**
     * Sekcje, które bieżące konto może otworzyć, pogrupowane etykietą grupy.
     *
     * @return array<string, list<VisibleNavigationItem>>
     */
    public function groups(Request $request): array
    {
        return $this->navigation->grouped($this->zone->get(), $this->account->require(), $this->items(), $request);
    }
}
