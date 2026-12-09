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
 * Panel sklepu po zalogowaniu (strefa `shop_admin`): `dashboard` to cel po logowaniu. Kolejne sekcje dostają
 * uprawnienie trasy z Enums\ShopAdminPermission (`ZonePermission::middleware()`).
 */
Route::view('dashboard', 'shop::admin.dashboard')->name('dashboard');
