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
use Simplysmart\Shop\Http\Controllers\Storefront\CatalogController;
use Simplysmart\Shop\Http\Controllers\Storefront\PageController;

/*
 * Witryna sklepu na `/` (ładowana po trasach aplikacji przy `shop.storefront.enabled`, więc zastępuje `/` projektu),
 * w grupie `web` (sesja — nagłówek rozpoznaje zalogowanego klienta): strony z sekcji (etap 4 — strona główna i strony
 * pod `/strona/{slug}`) i katalog (etap 2c): kategoria, produkt i wyszukiwanie.
 */
Route::middleware('web')->group(static function (): void {
    Route::get('/', [PageController::class, 'home'])->name(PageController::HOME);
    Route::get('strona/{slug}', [PageController::class, 'show'])->name(PageController::PAGE);
    Route::get('kategoria/{slug}', [CatalogController::class, 'category'])->name(CatalogController::CATEGORY);
    Route::get('produkt/{slug}', [CatalogController::class, 'product'])->name(CatalogController::PRODUCT);
    Route::get('szukaj', [CatalogController::class, 'search'])->name(CatalogController::SEARCH);
});
