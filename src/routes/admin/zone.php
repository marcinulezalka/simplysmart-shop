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
use Simplysmart\Shop\Http\Controllers\Admin\DiscountCodeController;
use Simplysmart\Shop\Http\Controllers\Admin\FeatureController;
use Simplysmart\Shop\Http\Controllers\Admin\FooterController;
use Simplysmart\Shop\Http\Controllers\Admin\NewsletterController;
use Simplysmart\Shop\Http\Controllers\Admin\OrderController;
use Simplysmart\Shop\Http\Controllers\Admin\PageController;
use Simplysmart\Shop\Http\Controllers\Admin\PageSectionController;
use Simplysmart\Shop\Http\Controllers\Admin\ProductController;
use Simplysmart\Shop\Http\Controllers\Admin\ProductImageController;
use Simplysmart\Shop\Http\Controllers\Admin\ReturnController;
use Simplysmart\Shop\Http\Controllers\Admin\ShipmentController;
use Simplysmart\Shop\Http\Controllers\Admin\ShippingMethodController;
use Simplysmart\Shop\Http\Controllers\Admin\StockController;
use Simplysmart\Shop\Http\Controllers\Admin\VariantController;
use Simplysmart\Shop\Http\Controllers\Admin\WarehouseController;

/*
 * Panel sklepu po zalogowaniu (strefa `shop_admin`): `dashboard` to cel po logowaniu. Sekcje dostają uprawnienie trasy
 * z Enums\ShopAdminPermission (`ZonePermission::middleware()` — przy kilku wystarczy dowolne); szuflada
 * (Navigation\AdminNavigation) czyta je z tras.
 */
Route::view('dashboard', 'shop::admin.dashboard')->name('dashboard');

/*
 * Sprzedaż (etap 6): zamówienia — podgląd z `orders.view` albo `orders.manage`, zmiana stanu i anulowanie tylko
 * z `orders.manage` (także nadanie przesyłki i etykieta, etap 8); kody rabatowe z `promotions.manage`. Zmiany z limitem żądań.
 */
Route::middleware(ZonePermission::middleware(ShopAdminPermission::OrdersView, ShopAdminPermission::OrdersManage))->group(static function (): void {
    Route::get('orders', [OrderController::class, 'index'])->name(OrderController::INDEX);
    Route::get('orders/{order}', [OrderController::class, 'show'])->name(OrderController::SHOW);
    Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
    Route::get('returns', [ReturnController::class, 'index'])->name(ReturnController::INDEX);
    Route::get('returns/{return}', [ReturnController::class, 'show'])->name(ReturnController::SHOW);
});

Route::middleware([ZonePermission::middleware(ShopAdminPermission::OrdersManage), 'throttle:60,1'])->group(static function (): void {
    Route::put('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status.update');
    Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('orders/{order}/invoice', [OrderController::class, 'issueInvoice'])->name('orders.invoice.store');
    Route::put('returns/{return}', [ReturnController::class, 'update'])->name('returns.update');
    Route::post('orders/{order}/shipments', [ShipmentController::class, 'store'])->name('orders.shipments.store');
    Route::post('shipments/{shipment}/refresh', [ShipmentController::class, 'refresh'])->name('shipments.refresh');
    Route::get('shipments/{shipment}/label', [ShipmentController::class, 'label'])->name('shipments.label');
});

/*
 * Metody dostawy (etap 8): tylko z `sales.configure`, zmiany z limitem żądań.
 */
Route::middleware(ZonePermission::middleware(ShopAdminPermission::SalesConfigure))->group(static function (): void {
    Route::get('shipping/methods', [ShippingMethodController::class, 'index'])->name(ShippingMethodController::INDEX);
});

Route::middleware([ZonePermission::middleware(ShopAdminPermission::SalesConfigure), 'throttle:60,1'])->group(static function (): void {
    Route::post('shipping/methods', [ShippingMethodController::class, 'store'])->name('shipping.methods.store');
    Route::put('shipping/methods/{method}', [ShippingMethodController::class, 'update'])->name('shipping.methods.update');
    Route::delete('shipping/methods/{method}', [ShippingMethodController::class, 'destroy'])->name('shipping.methods.destroy');
});

Route::middleware(ZonePermission::middleware(ShopAdminPermission::PromotionsManage))->group(static function (): void {
    Route::get('promotions/codes', [DiscountCodeController::class, 'index'])->name(DiscountCodeController::INDEX);
    Route::get('newsletter/campaigns', [NewsletterController::class, 'campaigns'])->name(NewsletterController::CAMPAIGNS);
    Route::get('newsletter/campaigns/{campaign}', [NewsletterController::class, 'edit'])->name(NewsletterController::CAMPAIGN);
    Route::get('newsletter/subscribers', [NewsletterController::class, 'subscribers'])->name(NewsletterController::SUBSCRIBERS);
    Route::get('newsletter/subscribers.csv', [NewsletterController::class, 'export'])->name('newsletter.subscribers.export');
});

Route::middleware([ZonePermission::middleware(ShopAdminPermission::PromotionsManage), 'throttle:60,1'])->group(static function (): void {
    Route::post('promotions/codes', [DiscountCodeController::class, 'store'])->name('promotions.codes.store');
    Route::put('promotions/codes/{code}', [DiscountCodeController::class, 'update'])->name('promotions.codes.update');
    Route::delete('promotions/codes/{code}', [DiscountCodeController::class, 'destroy'])->name('promotions.codes.destroy');
    Route::post('newsletter/campaigns', [NewsletterController::class, 'store'])->name('newsletter.campaigns.store');
    Route::put('newsletter/campaigns/{campaign}', [NewsletterController::class, 'update'])->name('newsletter.campaigns.update');
    Route::delete('newsletter/campaigns/{campaign}', [NewsletterController::class, 'destroy'])->name('newsletter.campaigns.destroy');
    Route::post('newsletter/campaigns/{campaign}/test', [NewsletterController::class, 'test'])->name('newsletter.campaigns.test');
    Route::post('newsletter/campaigns/{campaign}/send', [NewsletterController::class, 'send'])->name('newsletter.campaigns.send');
});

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

/*
 * Magazyn (etap 3): podgląd z `inventory.view` albo `inventory.manage`, zmiany tylko z `inventory.manage`.
 */
Route::middleware(ZonePermission::middleware(ShopAdminPermission::InventoryView, ShopAdminPermission::InventoryManage))->group(static function (): void {
    Route::get('inventory/stock', [StockController::class, 'index'])->name(StockController::INDEX);
    Route::get('inventory/stock/{variant}', [StockController::class, 'show'])->name(StockController::SHOW);
    Route::get('inventory/warehouses', [WarehouseController::class, 'index'])->name(WarehouseController::INDEX);
});

Route::middleware([ZonePermission::middleware(ShopAdminPermission::InventoryManage), 'throttle:60,1'])->group(static function (): void {
    Route::post('inventory/stock/{variant}/movements', [StockController::class, 'storeMovement'])->name('inventory.stock.movements.store');
    Route::post('inventory/stock/{variant}/transfers', [StockController::class, 'transfer'])->name('inventory.stock.transfers.store');
    Route::post('inventory/warehouses', [WarehouseController::class, 'store'])->name('inventory.warehouses.store');
    Route::put('inventory/warehouses/{warehouse}', [WarehouseController::class, 'update'])->name('inventory.warehouses.update');
    Route::delete('inventory/warehouses/{warehouse}', [WarehouseController::class, 'destroy'])->name('inventory.warehouses.destroy');
});

/*
 * Witryna (etap 4): strony z sekcjami i stopka — tylko z `website.manage`, zmiany z limitem żądań.
 */
Route::middleware(ZonePermission::middleware(ShopAdminPermission::WebsiteManage))->group(static function (): void {
    Route::get('website/pages', [PageController::class, 'index'])->name(PageController::INDEX);
    Route::get('website/pages/{page}', [PageController::class, 'edit'])->name(PageController::EDIT);
    Route::get('website/footer', [FooterController::class, 'index'])->name(FooterController::INDEX);
});

Route::middleware([ZonePermission::middleware(ShopAdminPermission::WebsiteManage), 'throttle:60,1'])->group(static function (): void {
    Route::post('website/pages', [PageController::class, 'store'])->name('website.pages.store');
    Route::put('website/pages/{page}', [PageController::class, 'update'])->name('website.pages.update');
    Route::delete('website/pages/{page}', [PageController::class, 'destroy'])->name('website.pages.destroy');
    Route::post('website/pages/{page}/sections', [PageSectionController::class, 'store'])->name('website.pages.sections.store');
    Route::put('website/sections/{section}', [PageSectionController::class, 'update'])->name('website.pages.sections.update');
    Route::post('website/sections/{section}/move', [PageSectionController::class, 'move'])->name('website.pages.sections.move');
    Route::delete('website/sections/{section}', [PageSectionController::class, 'destroy'])->name('website.pages.sections.destroy');

    Route::post('website/footer/columns', [FooterController::class, 'storeColumn'])->name('website.footer.columns.store');
    Route::put('website/footer/columns/{column}', [FooterController::class, 'updateColumn'])->name('website.footer.columns.update');
    Route::delete('website/footer/columns/{column}', [FooterController::class, 'destroyColumn'])->name('website.footer.columns.destroy');
    Route::post('website/footer/columns/{column}/links', [FooterController::class, 'storeLink'])->name('website.footer.links.store');
    Route::put('website/footer/links/{link}', [FooterController::class, 'updateLink'])->name('website.footer.links.update');
    Route::delete('website/footer/links/{link}', [FooterController::class, 'destroyLink'])->name('website.footer.links.destroy');
});
