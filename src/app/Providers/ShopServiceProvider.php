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

namespace Simplysmart\Shop\Providers;

use Illuminate\Config\Repository;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Simplysmart\Polygon\Assets\PackageAssets;
use Simplysmart\Polygon\Install\InstallFiles;
use Simplysmart\Polygon\Zones\ZoneServiceProvider;
use Simplysmart\Shop\Console\Commands\CancelUnpaidOrders;
use Simplysmart\Shop\Console\Commands\CheckIntegrations;
use Simplysmart\Shop\Console\Commands\CreateShopAccount;
use Simplysmart\Shop\Console\Commands\CreateShopAdminAccount;
use Simplysmart\Shop\Console\Commands\DeliverInvoices;
use Simplysmart\Shop\Console\Commands\PruneCarts;
use Simplysmart\Shop\Console\Commands\PruneStockReservations;
use Simplysmart\Shop\Payments\PaymentGateway;
use Simplysmart\Shop\Payments\Tpay\TpayGateway;
use Simplysmart\Shop\Support\ShopAssets;
use Simplysmart\Shop\View\Composers\StorefrontFooterComposer;
use Simplysmart\Shop\View\Composers\StorefrontHeaderComposer;

/**
 * Provider paczki shop (auto-discovery) i strefy klientów `shop` na mechanizmie stref polygon: config `shop.*`
 * (także strefy panelu — Providers\ShopAdminServiceProvider), migracje, widoki i teksty `shop::`, plik instalacji ról
 * i uprawnień, katalog `public/` z buildem (Assets\PackageAssets polygonu) i komendy kont obu stref oraz
 * sprzątania; operator płatności Payments\PaymentGateway to Tpay. Witryna na `/`
 * (routes/root.php) ładuje się po trasach aplikacji tylko przy `shop.storefront.enabled` (SHOP_STOREFRONT), bo wszystkie
 * środowiska projektu dostają tę samą paczkę.
 */
final class ShopServiceProvider extends ZoneServiceProvider
{
    public const string ZONE = 'shop';

    public const string ROOT = __DIR__ . '/../..';

    /** Trasy witryny na `/` (strony z sekcji i katalog), ładowane przy `shop.storefront.enabled`. */
    public const string STOREFRONT_ROUTES = self::ROOT . '/routes/root.php';

    public function register(): void
    {
        $this->mergeConfigFrom(self::ROOT . '/config/shop.php', self::ZONE);
        $this->app->bind(PaymentGateway::class, TpayGateway::class);
        $this->loadMigrationsFrom(self::ROOT . '/database/migrations');
        $this->loadViewsFrom(self::ROOT . '/resources/views', self::ZONE);
        $this->loadTranslationsFrom(self::ROOT . '/lang', self::ZONE);
        $this->callAfterResolving(InstallFiles::class, static fn(InstallFiles $files) => $files->add(self::ROOT . '/database/install/shop.json'));
        $this->callAfterResolving(ViewFactory::class, static function (ViewFactory $views): void {
            $views->composer('shop::components.header', StorefrontHeaderComposer::class);
            $views->composer('shop::components.footer', StorefrontFooterComposer::class);
        });
        $this->callAfterResolving(PackageAssets::class, static fn(PackageAssets $assets) => $assets->add(self::ZONE, ShopAssets::PUBLIC_PATH));

        $this->app->booted(function (): void {
            if ($this->app->make(Repository::class)->boolean(self::ZONE . '.storefront.enabled')) {
                $this->loadRoutesFrom(self::STOREFRONT_ROUTES);
            }
        });

        if ($this->app->runningInConsole()) {
            $this->commands([CreateShopAccount::class, CreateShopAdminAccount::class, PruneStockReservations::class, PruneCarts::class, CancelUnpaidOrders::class, DeliverInvoices::class, CheckIntegrations::class]);
            $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
                $schedule->command(PruneStockReservations::class)->everyFiveMinutes();
                $schedule->command(PruneCarts::class)->daily();
                $schedule->command(CancelUnpaidOrders::class)->everyFifteenMinutes();
                $schedule->command(DeliverInvoices::class)->everyFiveMinutes();
            });
        }
    }

    protected function routeNamePrefix(): string
    {
        return self::ZONE;
    }

    protected function zoneConfig(): array
    {
        return $this->app->make(Repository::class)->array(self::ZONE . '.zone', []);
    }

    protected function routesPath(): string
    {
        return self::ROOT . '/routes/shop';
    }
}
