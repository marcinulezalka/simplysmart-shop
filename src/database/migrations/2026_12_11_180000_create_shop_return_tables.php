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
use Simplysmart\Polygon\Models\Invoice;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\OrderItem;
use Simplysmart\Shop\Models\OrderReturn;
use Simplysmart\Shop\Models\OrderReturnItem;
use Simplysmart\Shop\Models\Payment;

/**
 * Zwroty (etap 10a): zwroty zamówień z pozycjami i kwotą zwrotu oraz kwota już zwrócona z płatności (zwroty częściowe
 * w Tpay). Tabele z historią; zwroty także z pulą id.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create(OrderReturn::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            $table->foreignId(Order::FOREIGN_KEY)->constrained(Order::TABLE)->restrictOnDelete();
            $table->string(OrderReturn::REASON, 20);
            $table->text(OrderReturn::CUSTOMER_NOTE)->nullable();
            $table->string(OrderReturn::BANK_ACCOUNT, OrderReturn::BANK_ACCOUNT_MAX_LENGTH)->nullable();
            $table->unsignedInteger(OrderReturn::REFUND_AMOUNT)->default(0);
            $table->unsignedInteger(OrderReturn::SHIPPING_REFUND)->default(0);
            $table->text(OrderReturn::DECISION_NOTE)->nullable();
            $table->timestamp(OrderReturn::REQUESTED_AT);
            $table->timestamp(OrderReturn::RECEIVED_AT)->nullable();
            $table->timestamp(OrderReturn::REFUNDED_AT)->nullable();
            $table->foreignId(OrderReturn::CORRECTION_INVOICE_ID)->nullable()->constrained(Invoice::TABLE)->nullOnDelete();
            Columns::closing($table);
        });

        Schema::create(OrderReturnItem::TABLE, static function (Blueprint $table): void {
            $table->id();
            $table->foreignId(OrderReturn::FOREIGN_KEY)->constrained(OrderReturn::TABLE)->cascadeOnDelete();
            $table->foreignId(OrderReturnItem::ORDER_ITEM_ID)->constrained(OrderItem::TABLE)->restrictOnDelete();
            $table->unsignedInteger(OrderReturnItem::QUANTITY);
            $table->unsignedInteger(OrderReturnItem::REFUND);
            $table->timestamps();
        });

        Schema::table(Payment::TABLE, static function (Blueprint $table): void {
            $table->unsignedInteger(Payment::REFUNDED_AMOUNT)->default(0)->after(Payment::AMOUNT);
        });

        $history = app(History::class);
        $history->create(OrderReturn::TABLE);
        app(IdSlots::class)->reserve(OrderReturn::TABLE);
        $history->create(OrderReturnItem::TABLE);
        $history->sync(Payment::TABLE);
    }

    public function down(): void
    {
        $history = app(History::class);
        $history->dropTriggers(Payment::TABLE);
        Schema::table(Payment::TABLE, static function (Blueprint $table): void {
            $table->dropColumn(Payment::REFUNDED_AMOUNT);
        });
        $history->sync(Payment::TABLE);
        foreach ([OrderReturnItem::TABLE, OrderReturn::TABLE] as $table) {
            if (Schema::hasTable($table)) {
                $history->drop($table);
            }
            Schema::dropIfExists($table);
        }
    }
};
