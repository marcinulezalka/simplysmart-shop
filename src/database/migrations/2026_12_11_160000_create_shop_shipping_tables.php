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

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Simplysmart\Polygon\Database\Columns;
use Simplysmart\Polygon\Database\History;
use Simplysmart\Polygon\Database\IdSlots;
use Simplysmart\Polygon\Models\Dictionaries\Country;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\Shipment;
use Simplysmart\Shop\Models\ShippingMethod;
use Simplysmart\Shop\Models\ShippingRate;

/**
 * Dostawy (etap 8): metody dostawy organizacji z przewoźnikiem, pobraniem, progiem darmowej dostawy i domyślną paczką,
 * ceny metod per kraj z progami wagowymi, przesyłki nadane u przewoźników, a na zamówieniu — wybrana metoda (kopia nazwy
 * i przewoźnika), punkt odbioru, pobranie z dopłatą i waga. Tabele z historią; metody i przesyłki z pulą id.
 */
return new class extends Migration {
    /** @var list<string> */
    private const array ORDER_COLUMNS = [
        Order::SHIPPING_METHOD_NAME,
        Order::SHIPPING_CARRIER,
        Order::SHIPPING_POINT,
        Order::CASH_ON_DELIVERY,
        Order::COD_FEE,
        Order::WEIGHT,
    ];

    public function up(): void
    {
        Schema::create(ShippingMethod::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            $table->string(ShippingMethod::CARRIER, 20);
            $table->string(ShippingMethod::CARRIER_SERVICE, ShippingMethod::CARRIER_SERVICE_MAX_LENGTH)->nullable();
            $table->boolean(ShippingMethod::REQUIRES_POINT)->default(false);
            $table->boolean(ShippingMethod::COD_ALLOWED)->default(false);
            $table->unsignedInteger(ShippingMethod::COD_FEE)->default(0);
            $table->unsignedInteger(ShippingMethod::FREE_FROM)->nullable();
            $table->unsignedSmallInteger(ShippingMethod::PARCEL_LENGTH)->nullable();
            $table->unsignedSmallInteger(ShippingMethod::PARCEL_WIDTH)->nullable();
            $table->unsignedSmallInteger(ShippingMethod::PARCEL_HEIGHT)->nullable();
            $table->string(ShippingMethod::PARCEL_TEMPLATE, 20)->nullable();
            Columns::closing($table, i18n: true);
        });

        Schema::create(ShippingRate::TABLE, static function (Blueprint $table): void {
            $table->id();
            $table->foreignId(ShippingMethod::FOREIGN_KEY)->constrained(ShippingMethod::TABLE)->cascadeOnDelete();
            $table->foreignId(ShippingRate::COUNTRY_ID)->constrained((new Country())->getTable())->restrictOnDelete();
            $table->unsignedInteger(ShippingRate::MAX_WEIGHT)->nullable();
            $table->unsignedInteger(ShippingRate::PRICE);
            $table->timestamps();
            $table->index([ShippingMethod::FOREIGN_KEY, ShippingRate::COUNTRY_ID]);
        });

        Schema::create(Shipment::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            $table->foreignId(Order::FOREIGN_KEY)->constrained(Order::TABLE)->restrictOnDelete();
            $table->string(Shipment::CARRIER, 20);
            $table->string(Shipment::EXTERNAL_ID, Shipment::TEXT_MAX_LENGTH)->nullable();
            $table->string(Shipment::TRACKING_NUMBER, Shipment::TEXT_MAX_LENGTH)->nullable();
            $table->string(Shipment::TRACKING_URL, Shipment::URL_MAX_LENGTH)->nullable();
            $table->string(Shipment::LABEL_PATH)->nullable();
            $table->timestamp(Shipment::NOTIFIED_AT)->nullable();
            Columns::closing($table);
        });

        Schema::table(Order::TABLE, static function (Blueprint $table): void {
            $table->foreignId(ShippingMethod::FOREIGN_KEY)->nullable()->after(Order::FREE_SHIPPING)->constrained(ShippingMethod::TABLE)->nullOnDelete();
            $table->string(Order::SHIPPING_METHOD_NAME)->nullable()->after(ShippingMethod::FOREIGN_KEY);
            $table->string(Order::SHIPPING_CARRIER, 20)->nullable()->after(Order::SHIPPING_METHOD_NAME);
            $table->string(Order::SHIPPING_POINT, 64)->nullable()->after(Order::SHIPPING_CARRIER);
            $table->boolean(Order::CASH_ON_DELIVERY)->default(false)->after(Order::SHIPPING_POINT);
            $table->unsignedInteger(Order::COD_FEE)->default(0)->after(Order::CASH_ON_DELIVERY);
            $table->unsignedInteger(Order::WEIGHT)->default(0)->after(Order::COD_FEE);
        });

        $history = app(History::class);
        $history->sync(Order::TABLE);
        foreach ([ShippingMethod::TABLE, Shipment::TABLE] as $table) {
            $history->create($table);
            app(IdSlots::class)->reserve($table);
        }
        $history->create(ShippingRate::TABLE);
    }

    public function down(): void
    {
        $history = app(History::class);
        $history->dropTriggers(Order::TABLE);
        Schema::table(Order::TABLE, static function (Blueprint $table): void {
            $table->dropConstrainedForeignId(ShippingMethod::FOREIGN_KEY);
            $table->dropColumn(self::ORDER_COLUMNS);
        });
        $history->sync(Order::TABLE);
        foreach ([Shipment::TABLE, ShippingRate::TABLE, ShippingMethod::TABLE] as $table) {
            if (Schema::hasTable($table)) {
                $history->drop($table);
            }
            Schema::dropIfExists($table);
        }
    }
};
