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
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Zones\ZoneMiddlewareRegistrar;
use Simplysmart\Shop\Http\Controllers\Storefront\CartController;
use Simplysmart\Shop\Http\Controllers\Storefront\CatalogController;
use Simplysmart\Shop\Http\Controllers\Storefront\CheckoutController;
use Simplysmart\Shop\Http\Controllers\Storefront\FeedController;
use Simplysmart\Shop\Http\Controllers\Storefront\InvoiceController;
use Simplysmart\Shop\Http\Controllers\Storefront\NewsletterController;
use Simplysmart\Shop\Http\Controllers\Storefront\PageController;
use Simplysmart\Shop\Http\Controllers\Storefront\PaymentController;
use Simplysmart\Shop\Http\Controllers\Storefront\ReturnController;
use Simplysmart\Shop\Providers\ShopServiceProvider;

/*
 * Witryna sklepu na `/` (ładowana po trasach aplikacji przy `shop.storefront.enabled`, więc zastępuje `/` projektu),
 * w grupie middleware strefy `shop` (etap 6): sesja, token CSRF i zalogowany klient są te same co na ekranach konta, więc
 * koszyk i zamówienie widzą klienta. Strony z sekcji (etap 4 — strona główna i strony pod `/strona/{slug}`), katalog
 * (etap 2c): kategoria, produkt i wyszukiwanie, koszyk i zamówienie (etap 6, zmiany z limitem żądań) oraz płatność
 * zamówienia pod podpisanym adresem (etap 7).
 */
Route::middleware(ZoneMiddlewareRegistrar::group(app(ZoneRegistry::class)->get(ShopServiceProvider::ZONE)))->group(static function (): void {
    Route::get('/', [PageController::class, 'home'])->name(PageController::HOME);
    Route::get('strona/{slug}', [PageController::class, 'show'])->name(PageController::PAGE);
    Route::get('kategoria/{slug}', [CatalogController::class, 'category'])->name(CatalogController::CATEGORY);
    Route::get('produkt/{slug}', [CatalogController::class, 'product'])->name(CatalogController::PRODUCT);
    Route::get('szukaj', [CatalogController::class, 'search'])->name(CatalogController::SEARCH);

    Route::get('koszyk', [CartController::class, 'show'])->name(CartController::SHOW);
    Route::get('zamowienie', [CheckoutController::class, 'show'])->name(CheckoutController::SHOW);
    Route::get('zamowienie/{order}/dziekujemy', [CheckoutController::class, 'thanks'])->name(CheckoutController::THANKS);
    Route::get('zamowienie/{order}/zwrot', [ReturnController::class, 'create'])->middleware('signed')->name(ReturnController::CREATE);
    Route::post('zamowienie/{order}/zwrot', [ReturnController::class, 'store'])->middleware(['signed', 'throttle:10,1'])->name(ReturnController::STORE);
    Route::get('zamowienie/{order}/faktura', InvoiceController::class)->middleware('signed')->name(InvoiceController::DOWNLOAD);
    Route::get('zamowienie/{order}/platnosc', [PaymentController::class, 'pay'])->middleware(['signed', 'throttle:20,1'])->name(PaymentController::PAY);

    Route::middleware('throttle:60,1')->group(static function (): void {
        Route::post('koszyk', [CartController::class, 'add'])->name(CartController::ADD);
        Route::post('koszyk/kod', [CartController::class, 'applyCode'])->name(CartController::CODE);
        Route::delete('koszyk/kod', [CartController::class, 'removeCode'])->name(CartController::CODE_REMOVE);
        Route::put('koszyk/{variant}', [CartController::class, 'update'])->name(CartController::UPDATE);
        Route::delete('koszyk/{variant}', [CartController::class, 'remove'])->name(CartController::REMOVE);
    });
    Route::post('newsletter', [NewsletterController::class, 'subscribe'])->middleware('throttle:5,1')->name(NewsletterController::SUBSCRIBE);
    Route::get('newsletter/{subscriber}/potwierdz', [NewsletterController::class, 'confirm'])->middleware('signed')->name(NewsletterController::CONFIRM);
    Route::get('newsletter/{subscriber}/wypisz', [NewsletterController::class, 'unsubscribe'])->middleware('signed')->name(NewsletterController::UNSUBSCRIBE);
    Route::post('zamowienie', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name(CheckoutController::STORE);
});

/*
 * Powiadomienie operatora płatności (etap 7): serwer–serwer, bez sesji, ciasteczek i CSRF — autentyczność sprawdza
 * podpis i suma kontrolna (Payments\PaymentGateway::notification()).
 */
Route::post('platnosci/tpay', [PaymentController::class, 'notify'])->middleware('throttle:120,1')->name(PaymentController::NOTIFY);

/*
 * Wypis z newslettera z nagłówka List-Unsubscribe-Post (RFC 8058) i przycisku strony wypisu (etap 10c): podpisany
 * POST bez sesji i CSRF — klient poczty nie ma tokenu formularza.
 */
Route::post('newsletter/{subscriber}/wypisz', [NewsletterController::class, 'oneClick'])->middleware(['signed', 'throttle:30,1'])->name(NewsletterController::ONE_CLICK);

/*
 * Feedy produktowe (etap 10d): Google Merchant i katalog Meta w każdym języku sklepu oraz Ceneo — publicznie, bez sesji,
 * z pamięci podręcznej.
 */
Route::get('feeds/google-{locale}.xml', [FeedController::class, 'google'])->whereAlpha('locale')->name(FeedController::GOOGLE);
Route::get('feeds/meta-{locale}.xml', [FeedController::class, 'meta'])->whereAlpha('locale')->name(FeedController::META);
Route::get('feeds/ceneo.xml', [FeedController::class, 'ceneo'])->name(FeedController::CENEO);
