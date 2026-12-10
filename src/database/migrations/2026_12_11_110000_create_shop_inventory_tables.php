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
use Simplysmart\Shop\Models\StockLevel;
use Simplysmart\Shop\Models\StockMovement;
use Simplysmart\Shop\Models\StockReservation;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Models\Warehouse;

/**
 * Magazyn (etap 3) w organizacji: magazyny (sprzedażowe liczą się do stanu witryny), stan wariantu w magazynie, ruchy
 * (dziennik zmian stanu ze stanem po ruchu) i rezerwacje dostępnego stanu z terminem wygaśnięcia. Wariant dostaje flagę
 * sprzedaży bez stanu (towar na zamówienie). Każda tabela z historią; magazyny także z pulą id.
 */
return new class extends Migration {
    /** @var list<string> Tabele bez kolumn standardowych, w kolejności tworzenia. */
    private const array PLAIN_TABLES = [
        StockLevel::TABLE,
        StockMovement::TABLE,
        StockReservation::TABLE,
    ];

    public function up(): void
    {
        Schema::create(Warehouse::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            $table->string(Warehouse::CODE, Warehouse::CODE_MAX_LENGTH);
            $table->boolean(Warehouse::IS_SELLABLE)->default(true);
            Columns::closing($table);
            $table->unique([Organization::FOREIGN_KEY, Warehouse::CODE]);
        });

        Schema::create(StockLevel::TABLE, static function (Blueprint $table): void {
            $table->id();
            $table->foreignId(Warehouse::FOREIGN_KEY)->constrained(Warehouse::TABLE)->restrictOnDelete();
            $table->foreignId(Variant::FOREIGN_KEY)->constrained(Variant::TABLE)->cascadeOnDelete();
            $table->integer(StockLevel::QUANTITY)->default(0);
            $table->timestamps();
            $table->unique([Warehouse::FOREIGN_KEY, Variant::FOREIGN_KEY]);
        });

        Schema::create(StockMovement::TABLE, static function (Blueprint $table): void {
            $table->id();
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            $table->foreignId(Warehouse::FOREIGN_KEY)->constrained(Warehouse::TABLE)->restrictOnDelete();
            $table->foreignId(Variant::FOREIGN_KEY)->constrained(Variant::TABLE)->cascadeOnDelete();
            $table->string(StockMovement::TYPE, 20);
            $table->integer(StockMovement::QUANTITY);
            $table->integer(StockMovement::BALANCE);
            $table->string(StockMovement::REFERENCE, StockMovement::REFERENCE_MAX_LENGTH)->nullable();
            $table->string(StockMovement::NOTE, StockMovement::NOTE_MAX_LENGTH)->nullable();
            $table->string(StockMovement::TRANSFER_KEY, 32)->nullable()->index();
            $table->timestamps();
            $table->index([Variant::FOREIGN_KEY, 'created_at']);
        });

        Schema::create(StockReservation::TABLE, static function (Blueprint $table): void {
            $table->id();
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            $table->foreignId(Variant::FOREIGN_KEY)->constrained(Variant::TABLE)->cascadeOnDelete();
            $table->unsignedInteger(StockReservation::QUANTITY);
            $table->string(StockReservation::HOLDER, StockReservation::HOLDER_MAX_LENGTH)->index();
            $table->timestamp(StockReservation::EXPIRES_AT);
            $table->timestamps();
            $table->index([Variant::FOREIGN_KEY, StockReservation::EXPIRES_AT]);
        });

        Schema::table(Variant::TABLE, static function (Blueprint $table): void {
            $table->boolean(Variant::ALLOW_BACKORDER)->default(false)->after(Variant::WEIGHT);
        });

        $history = app(History::class);
        $history->create(Warehouse::TABLE);
        app(IdSlots::class)->reserve(Warehouse::TABLE);

        foreach (self::PLAIN_TABLES as $table) {
            $history->create($table);
        }

        $history->sync(Variant::TABLE);
    }

    public function down(): void
    {
        $history = app(History::class);
        $history->dropTriggers(Variant::TABLE);
        Schema::table(Variant::TABLE, static function (Blueprint $table): void {
            $table->dropColumn(Variant::ALLOW_BACKORDER);
        });
        $history->sync(Variant::TABLE);

        foreach ([...array_reverse(self::PLAIN_TABLES), Warehouse::TABLE] as $table) {
            if (Schema::hasTable($table)) {
                $history->drop($table);
            }

            Schema::dropIfExists($table);
        }
    }
};
