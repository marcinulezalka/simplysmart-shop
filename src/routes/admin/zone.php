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
use Simplysmart\Polygon\Zones\ZonePermission;
use Simplysmart\Shop\Enums\ShopAdminPermission;
use Simplysmart\Shop\Http\Controllers\Admin\CategoryController;
use Simplysmart\Shop\Http\Controllers\Admin\FeatureController;
use Simplysmart\Shop\Http\Controllers\Admin\ProductController;
use Simplysmart\Shop\Http\Controllers\Admin\ProductImageController;
use Simplysmart\Shop\Http\Controllers\Admin\VariantController;

/*
 * Panel sklepu po zalogowaniu (strefa `shop_admin`): `dashboard` to cel po logowaniu. Sekcje dostają uprawnienie trasy
 * z Enums\ShopAdminPermission (`ZonePermission::middleware()` — przy kilku wystarczy dowolne); szuflada
 * (Navigation\AdminNavigation) czyta je z tras.
 */
Route::view('dashboard', 'shop::admin.dashboard')->name('dashboard');

/*
 * Katalog (etap 2b): podgląd z `catalog.view`, zmiany z `catalog.manage` i limitem żądań.
 */
Route::middleware(ZonePermission::middleware(ShopAdminPermission::CatalogView, ShopAdminPermission::CatalogManage))->group(static function (): void {
    Route::get('catalog/categories', [CategoryController::class, 'index'])->name(CategoryController::INDEX);
    Route::get('catalog/features', [FeatureController::class, 'index'])->name(FeatureController::INDEX);
    Route::get('catalog/products', [ProductController::class, 'index'])->name(ProductController::INDEX);
    Route::get('catalog/products/{product}', [ProductController::class, 'edit'])->name(ProductController::EDIT);
});

Route::middleware([ZonePermission::middleware(ShopAdminPermission::CatalogManage), 'throttle:60,1'])->group(static function (): void {
    Route::post('catalog/categories', [CategoryController::class, 'store'])->name('catalog.categories.store');
    Route::put('catalog/categories/{category}', [CategoryController::class, 'update'])->name('catalog.categories.update');
    Route::delete('catalog/categories/{category}', [CategoryController::class, 'destroy'])->name('catalog.categories.destroy');

    Route::post('catalog/features', [FeatureController::class, 'store'])->name('catalog.features.store');
    Route::put('catalog/features/{feature}', [FeatureController::class, 'update'])->name('catalog.features.update');
    Route::delete('catalog/features/{feature}', [FeatureController::class, 'destroy'])->name('catalog.features.destroy');
    Route::post('catalog/features/{feature}/values', [FeatureController::class, 'storeValue'])->name('catalog.features.values.store');
    Route::put('catalog/feature-values/{value}', [FeatureController::class, 'updateValue'])->name('catalog.features.values.update');
    Route::delete('catalog/feature-values/{value}', [FeatureController::class, 'destroyValue'])->name('catalog.features.values.destroy');

    Route::post('catalog/products', [ProductController::class, 'store'])->name('catalog.products.store');
    Route::put('catalog/products/{product}', [ProductController::class, 'update'])->name('catalog.products.update');
    Route::delete('catalog/products/{product}', [ProductController::class, 'destroy'])->name('catalog.products.destroy');
    Route::post('catalog/products/{product}/variants', [VariantController::class, 'store'])->name('catalog.products.variants.store');
    Route::put('catalog/variants/{variant}', [VariantController::class, 'update'])->name('catalog.products.variants.update');
    Route::delete('catalog/variants/{variant}', [VariantController::class, 'destroy'])->name('catalog.products.variants.destroy');
    Route::post('catalog/products/{product}/images', [ProductImageController::class, 'store'])->name('catalog.products.images.store');
    Route::delete('catalog/images/{image}', [ProductImageController::class, 'destroy'])->name('catalog.products.images.destroy');
});
