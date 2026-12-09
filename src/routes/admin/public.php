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

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Simplysmart\Polygon\Zones\ZoneRedirects;

/*
 * Wejście do panelu (`/admiro`): zalogowany — pulpit, gość — logowanie.
 */
Route::get('/', fn(ZoneRedirects $redirects): RedirectResponse => redirect()->to($redirects->entry()))->name('home');
