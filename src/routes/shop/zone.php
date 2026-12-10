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
use Simplysmart\Shop\Http\Controllers\Account\AddressController;
use Simplysmart\Shop\Http\Controllers\Account\DashboardController;
use Simplysmart\Shop\Http\Controllers\Account\OrderController;
use Simplysmart\Shop\Http\Controllers\Account\ProfileController;
use Simplysmart\Shop\Http\Controllers\Account\ReturnController;

/*
 * Panel klienta po zalogowaniu (strefa `shop`, etap 5): `dashboard` to cel po logowaniu, profil, książka adresów i zamówienia (etap 6);
 * bezpieczeństwo konta (`account.security`) daje polygon z widokiem paczki. Zmiany z limitem żądań.
 */
Route::get('konto', DashboardController::class)->name('dashboard');
Route::get('konto/profil', [ProfileController::class, 'edit'])->name('profile.edit');
Route::get('konto/adresy', [AddressController::class, 'index'])->name('addresses.index');
Route::get('konto/zamowienia', [OrderController::class, 'index'])->name('orders.index');
Route::get('konto/zamowienia/{order}', [OrderController::class, 'show'])->name('orders.show');
Route::get('konto/zamowienia/{order}/faktura', [OrderController::class, 'invoice'])->name('orders.invoice');
Route::get('konto/zamowienia/{order}/zwrot', [ReturnController::class, 'create'])->name('orders.returns.create');

Route::middleware('throttle:30,1')->group(static function (): void {
    Route::put('konto/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('konto/adresy', [AddressController::class, 'store'])->name('addresses.store');
    Route::put('konto/adresy/{address}', [AddressController::class, 'update'])->name('addresses.update');
    Route::delete('konto/adresy/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');
    Route::post('konto/zamowienia/{order}/zwrot', [ReturnController::class, 'store'])->name('orders.returns.store');
});
