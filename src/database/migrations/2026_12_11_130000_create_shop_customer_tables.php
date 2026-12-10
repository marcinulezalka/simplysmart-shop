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
use Simplysmart\Shop\Models\CustomerAddress;
use Simplysmart\Shop\Models\ShopAccount;

/**
 * Konta klientów (etap 5): telefon i czas akceptacji regulaminu na koncie strefy `shop` oraz książka adresów klienta
 * (odbiorca, firma z NIP-em, adres, kraj ze słownika polygonu, adres domyślny do dostawy i do faktury). Tabele
 * z historią; adresy także z pulą id.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table(ShopAccount::TABLE, static function (Blueprint $table): void {
            $table->string(ShopAccount::PHONE, ShopAccount::PHONE_MAX_LENGTH)->nullable();
            $table->timestamp(ShopAccount::TERMS_ACCEPTED_AT)->nullable();
        });

        Schema::create(CustomerAddress::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(ShopAccount::FOREIGN_KEY)->constrained(ShopAccount::TABLE)->cascadeOnDelete();
            $table->string(CustomerAddress::COMPANY_NAME)->nullable();
            $table->string(CustomerAddress::TAX_ID, CustomerAddress::TAX_ID_MAX_LENGTH)->nullable();
            $table->string(CustomerAddress::STREET, CustomerAddress::STREET_MAX_LENGTH);
            $table->string(CustomerAddress::POSTAL_CODE, CustomerAddress::POSTAL_CODE_MAX_LENGTH);
            $table->string(CustomerAddress::CITY, CustomerAddress::CITY_MAX_LENGTH);
            $table->foreignId(CustomerAddress::COUNTRY_ID)->constrained((new Country())->getTable())->restrictOnDelete();
            $table->string(CustomerAddress::PHONE, ShopAccount::PHONE_MAX_LENGTH)->nullable();
            $table->boolean(CustomerAddress::IS_SHIPPING_DEFAULT)->default(false);
            $table->boolean(CustomerAddress::IS_BILLING_DEFAULT)->default(false);
            Columns::closing($table);
        });

        $history = app(History::class);
        $history->sync(ShopAccount::TABLE);
        $history->create(CustomerAddress::TABLE);
        app(IdSlots::class)->reserve(CustomerAddress::TABLE);
    }

    public function down(): void
    {
        $history = app(History::class);

        if (Schema::hasTable(CustomerAddress::TABLE)) {
            $history->drop(CustomerAddress::TABLE);
        }

        Schema::dropIfExists(CustomerAddress::TABLE);
        $history->dropTriggers(ShopAccount::TABLE);
        Schema::table(ShopAccount::TABLE, static function (Blueprint $table): void {
            $table->dropColumn([ShopAccount::PHONE, ShopAccount::TERMS_ACCEPTED_AT]);
        });
        $history->sync(ShopAccount::TABLE);
    }
};
