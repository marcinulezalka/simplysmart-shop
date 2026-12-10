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
use Simplysmart\Shop\Http\Controllers\Account\RegistrationController;

/*
 * Trasy publiczne strefy `shop` (etap 5): rejestracja klienta — formularz i wysłanie (limit żądań; dalej zwykłe
 * logowanie kodem z e-maila i PIN-em).
 */
Route::get('rejestracja', [RegistrationController::class, 'create'])->name(RegistrationController::CREATE);
Route::post('rejestracja', [RegistrationController::class, 'store'])->middleware('throttle:10,1')->name('register.store');
