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
use Simplysmart\Polygon\Database\History;
use Simplysmart\Polygon\Models\Invoice;
use Simplysmart\Shop\Models\Order;

/**
 * Faktury zamówień (etap 9): klient prosi o fakturę w zamówieniu, zamówienie wskazuje fakturę polygonu (wysyłaną do
 * Fakturowni), błąd wystawienia oraz czas wysłania klientowi faktury i korekty.
 */
return new class extends Migration {
    /** @var list<string> */
    private const array COLUMNS = [Order::INVOICE_REQUESTED, Order::INVOICE_ERROR, Order::INVOICE_NOTIFIED_AT, Order::CORRECTION_NOTIFIED_AT];

    public function up(): void
    {
        Schema::table(Order::TABLE, static function (Blueprint $table): void {
            $table->boolean(Order::INVOICE_REQUESTED)->default(false)->after(Order::WEIGHT);
            $table->foreignId(Order::INVOICE_ID)->nullable()->after(Order::INVOICE_REQUESTED)->constrained(Invoice::TABLE)->nullOnDelete();
            $table->string(Order::INVOICE_ERROR)->nullable()->after(Order::INVOICE_ID);
            $table->timestamp(Order::INVOICE_NOTIFIED_AT)->nullable()->after(Order::INVOICE_ERROR);
            $table->timestamp(Order::CORRECTION_NOTIFIED_AT)->nullable()->after(Order::INVOICE_NOTIFIED_AT);
        });
        app(History::class)->sync(Order::TABLE);
    }

    public function down(): void
    {
        $history = app(History::class);
        $history->dropTriggers(Order::TABLE);
        Schema::table(Order::TABLE, static function (Blueprint $table): void {
            $table->dropConstrainedForeignId(Order::INVOICE_ID);
            $table->dropColumn(self::COLUMNS);
        });
        $history->sync(Order::TABLE);
    }
};
