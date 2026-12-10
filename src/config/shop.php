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
 * Strefy paczki shop na mechanizmie stref polygon (docs/strefy.md paczki polygon). Strefa klientów `shop` ma własne ekrany
 * logowania w Tailwindzie (Emerald & Ink, `shop::auth.*`); ekran bezpieczeństwa konta i maile — z polygonu do etapu 5.
 * Panel `/admiro` loguje się ekranami polygonu w M3, jak cały panel. SHOP_SLUG pusty (`SHOP_SLUG=`) — strefa klientów
 * bez segmentu URL (`/signin`, `/konto`), tylko na środowisku sklepu; domyślnie `sklep`, żeby inne środowiska projektu nie
 * zajmowały ścieżek w katalogu głównym.
 */
return [

    'zone' => [
        'name' => 'shop',
        'slug' => env('SHOP_SLUG', 'sklep'),
        'model' => ShopAccount::class,
        'texts' => 'shop',
        'views' => [
            'login' => 'shop::auth.login',
            'code' => 'shop::auth.code',
            'pin_setup' => 'shop::auth.pin-setup',
            'pin' => 'shop::auth.pin',
            'forgot_pin' => 'shop::auth.forgot-pin',
            'unlock' => 'shop::account.unlock',
            'security' => 'polygon::account.security',
        ],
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
        'views' => [
            'login' => 'polygon::auth.login',
            'code' => 'polygon::auth.code',
            'pin_setup' => 'polygon::auth.pin-setup',
            'pin' => 'polygon::auth.pin',
            'forgot_pin' => 'polygon::auth.forgot-pin',
            'unlock' => 'polygon::account.unlock',
            'security' => 'polygon::account.security',
        ],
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
