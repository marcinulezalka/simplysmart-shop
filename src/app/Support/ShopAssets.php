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

/**
 * Assety paczki budowane Vite paczki (`vite.config.js`, orkiestrator polygonu) do `public/build/`, wstawiane
 * w widokach przez `@packageAssets('shop', ShopAssets::ENTRIES)`.
 */
final class ShopAssets
{
    /** Katalog `public/` paczki z buildem (Assets\PackageAssets polygonu, `public/vendor/shop/`). */
    public const string PUBLIC_PATH = __DIR__ . '/../../public';

    /** @var list<string> Temat Tailwind strefy `shop` (tokeny Emerald & Ink) — witryna i panel klienta; panel /admiro ma M3 polygonu. */
    public const array ENTRIES = [
        'resources/css/app.css',
    ];

    /** @var list<string> Skrypt formularza zamówienia (wybór paczkomatu na mapie InPost, etap 8). */
    public const array CHECKOUT_ENTRIES = [
        'resources/js/checkout.js',
    ];
}
