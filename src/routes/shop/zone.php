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
 * Panel klienta po zalogowaniu (strefa `shop`): `dashboard` to cel po logowaniu. Etap 0 — sama strona startowa konta.
 */
Route::view('dashboard', 'shop::account.dashboard')->name('dashboard');
