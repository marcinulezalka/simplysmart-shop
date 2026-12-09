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

use Illuminate\Support\Facades\Route;

/*
 * Witryna sklepu na `/` (ładowana po trasach aplikacji przy `shop.storefront.enabled`, więc zastępuje `/` projektu).
 * Etap 0 — strona zastępcza; w etapie 4 strony z sekcji (Pages\PageRenderer).
 */
Route::view('/', 'shop::storefront.home')->name('shop.storefront.home');
