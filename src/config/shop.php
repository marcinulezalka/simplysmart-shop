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

use Simplysmart\Shop\Models\ShopAccount;
use Simplysmart\Shop\Models\ShopAdminAccount;

/*
 * Strefy paczki shop na mechanizmie stref polygon (docs/strefy.md paczki polygon). Etap 0: ekrany logowania, konta
 * i maile z widoków polygonu (`polygon::auth.*`, `polygon::account.*`, `polygon::mail`); w etapie 1 zastąpią je widoki
 * Tailwind sklepu. SHOP_SLUG pusty (`SHOP_SLUG=`) — strefa klientów bez segmentu URL (`/signin`, `/konto`), tylko na
 * środowisku sklepu; domyślnie `sklep`, żeby inne środowiska projektu nie zajmowały ścieżek w katalogu głównym.
 */
$views = [
    'login' => 'polygon::auth.login',
    'code' => 'polygon::auth.code',
    'pin_setup' => 'polygon::auth.pin-setup',
    'pin' => 'polygon::auth.pin',
    'forgot_pin' => 'polygon::auth.forgot-pin',
    'unlock' => 'polygon::account.unlock',
    'security' => 'polygon::account.security',
];

return [

    'zone' => [
        'name' => 'shop',
        'slug' => env('SHOP_SLUG', 'sklep'),
        'model' => ShopAccount::class,
        'texts' => 'shop',
        'views' => $views,
        'mail' => [
            'views' => 'polygon::mail',
        ],
    ],

    /*
     * Panel sklepu (Providers\ShopAdminServiceProvider): slug `admiro`, ekrany po zalogowaniu pod hashem sesji.
     */
    'admin_zone' => [
        'name' => 'shop_admin',
        'slug' => env('SHOP_ADMIN_SLUG', 'admiro'),
        'url_key' => true,
        'model' => ShopAdminAccount::class,
        'texts' => 'shop',
        'views' => $views,
        'mail' => [
            'views' => 'polygon::mail',
        ],
    ],

    /*
     * Witryna sklepu na `/` (routes/root.php, po trasach aplikacji) — tylko na środowisku sklepu (SHOP_STOREFRONT=true).
     */
    'storefront' => [
        'enabled' => (bool) env('SHOP_STOREFRONT', false),
    ],

];
