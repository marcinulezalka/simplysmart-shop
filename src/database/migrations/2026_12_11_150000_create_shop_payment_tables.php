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
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\Payment;

/**
 * Płatności (etap 7): próby zapłaty zamówienia u operatora (Tpay) oraz na zamówieniu czas opłacenia i termin płatności
 * (po nim nieopłacone zamówienie anuluje `shop:orders:cancel-unpaid`). Tabela z historią i pulą id.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table(Order::TABLE, static function (Blueprint $table): void {
            $table->timestamp(Order::PAID_AT)->nullable()->after(Order::PLACED_AT);
            $table->timestamp(Order::PAYMENT_DUE_AT)->nullable()->after(Order::PAID_AT)->index();
        });

        Schema::create(Payment::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            $table->foreignId(Order::FOREIGN_KEY)->constrained(Order::TABLE)->restrictOnDelete();
            $table->string(Payment::PROVIDER, 20);
            $table->string(Payment::EXTERNAL_ID, Payment::EXTERNAL_MAX_LENGTH)->nullable()->index();
            $table->string(Payment::TITLE, Payment::EXTERNAL_MAX_LENGTH)->nullable();
            $table->unsignedInteger(Payment::AMOUNT);
            $table->string(Payment::PAYMENT_URL, Payment::PAYMENT_URL_MAX_LENGTH)->nullable();
            $table->timestamp(Payment::PAID_AT)->nullable();
            $table->timestamp(Payment::REFUNDED_AT)->nullable();
            Columns::closing($table);
        });

        $history = app(History::class);
        $history->sync(Order::TABLE);
        $history->create(Payment::TABLE);
        app(IdSlots::class)->reserve(Payment::TABLE);
    }

    public function down(): void
    {
        $history = app(History::class);
        if (Schema::hasTable(Payment::TABLE)) {
            $history->drop(Payment::TABLE);
        }
        Schema::dropIfExists(Payment::TABLE);
        $history->dropTriggers(Order::TABLE);
        Schema::table(Order::TABLE, static function (Blueprint $table): void {
            $table->dropIndex([Order::PAYMENT_DUE_AT]);
            $table->dropColumn([Order::PAID_AT, Order::PAYMENT_DUE_AT]);
        });
        $history->sync(Order::TABLE);
    }
};
