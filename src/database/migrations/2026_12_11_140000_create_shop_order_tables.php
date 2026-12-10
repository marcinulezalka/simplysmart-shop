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
use Simplysmart\Shop\Models\Cart;
use Simplysmart\Shop\Models\CartItem;
use Simplysmart\Shop\Models\DiscountCode;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\OrderCounter;
use Simplysmart\Shop\Models\OrderItem;
use Simplysmart\Shop\Models\ShopAccount;
use Simplysmart\Shop\Models\Variant;

/**
 * Koszyk, zamówienia i kody rabatowe (etap 6): bufor bezpieczeństwa stanu na wariancie, kody rabatowe organizacji,
 * koszyki z pozycjami (rezerwują stan), zamówienia z pozycjami (kopia danych z chwili złożenia) i liczniki numerów
 * zamówień. Każda tabela z historią; kody rabatowe i zamówienia także z pulą id.
 */
return new class extends Migration {
    /** @var list<string> Tabele bez kolumn standardowych, w kolejności tworzenia. */
    private const array PLAIN_TABLES = [
        Cart::TABLE,
        CartItem::TABLE,
        OrderItem::TABLE,
        OrderCounter::TABLE,
    ];

    /** @var list<string> Tabele z kolumnami standardowymi i pulą id. */
    private const array DATA_TABLES = [
        DiscountCode::TABLE,
        Order::TABLE,
    ];

    public function up(): void
    {
        Schema::table(Variant::TABLE, static function (Blueprint $table): void {
            $table->unsignedInteger(Variant::SAFETY_STOCK)->nullable()->after(Variant::ALLOW_BACKORDER);
        });

        Schema::create(DiscountCode::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            $table->string(DiscountCode::CODE, DiscountCode::CODE_MAX_LENGTH);
            $table->string(DiscountCode::TYPE, 20);
            $table->unsignedInteger(DiscountCode::VALUE)->default(0);
            $table->unsignedInteger(DiscountCode::MIN_ORDER_VALUE)->nullable();
            $table->timestamp(DiscountCode::STARTS_AT)->nullable();
            $table->timestamp(DiscountCode::ENDS_AT)->nullable();
            Columns::closing($table);
            $table->unique([Organization::FOREIGN_KEY, DiscountCode::CODE]);
        });

        Schema::create(Cart::TABLE, static function (Blueprint $table): void {
            $table->id();
            $table->string(Cart::TOKEN, Cart::TOKEN_LENGTH)->unique();
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->cascadeOnDelete();
            $table->foreignId(ShopAccount::FOREIGN_KEY)->nullable()->constrained(ShopAccount::TABLE)->cascadeOnDelete();
            $table->foreignId(DiscountCode::FOREIGN_KEY)->nullable()->constrained(DiscountCode::TABLE)->nullOnDelete();
            $table->timestamps();
            $table->index('updated_at');
        });

        Schema::create(CartItem::TABLE, static function (Blueprint $table): void {
            $table->id();
            $table->foreignId(Cart::FOREIGN_KEY)->constrained(Cart::TABLE)->cascadeOnDelete();
            $table->foreignId(Variant::FOREIGN_KEY)->constrained(Variant::TABLE)->cascadeOnDelete();
            $table->unsignedInteger(CartItem::QUANTITY);
            $table->timestamps();
            $table->unique([Cart::FOREIGN_KEY, Variant::FOREIGN_KEY]);
        });

        Schema::create(Order::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            $table->foreignId(ShopAccount::FOREIGN_KEY)->nullable()->constrained(ShopAccount::TABLE)->nullOnDelete();
            $table->string(Order::NUMBER, Order::NUMBER_MAX_LENGTH);
            $table->string(Order::EMAIL);
            $table->string(Order::PHONE, ShopAccount::PHONE_MAX_LENGTH)->nullable();
            $table->unsignedInteger(Order::SUBTOTAL);
            $table->unsignedInteger(Order::DISCOUNT_TOTAL)->default(0);
            $table->unsignedInteger(Order::SHIPPING_TOTAL)->default(0);
            $table->unsignedInteger(Order::TOTAL);
            $table->foreignId(DiscountCode::FOREIGN_KEY)->nullable()->constrained(DiscountCode::TABLE)->nullOnDelete();
            $table->string(Order::DISCOUNT_CODE, DiscountCode::CODE_MAX_LENGTH)->nullable();
            $table->boolean(Order::FREE_SHIPPING)->default(false);
            $table->json(Order::SHIPPING_ADDRESS);
            $table->json(Order::BILLING_ADDRESS);
            $table->text(Order::NOTES)->nullable();
            $table->string(Order::LOCALE, 5);
            $table->timestamp(Order::PLACED_AT);
            $table->timestamp(Order::CANCELLED_AT)->nullable();
            Columns::closing($table);
            $table->unique([Organization::FOREIGN_KEY, Order::NUMBER]);
            $table->index([Organization::FOREIGN_KEY, Order::PLACED_AT]);
        });

        Schema::create(OrderItem::TABLE, static function (Blueprint $table): void {
            $table->id();
            $table->foreignId(Order::FOREIGN_KEY)->constrained(Order::TABLE)->cascadeOnDelete();
            $table->foreignId(Variant::FOREIGN_KEY)->nullable()->constrained(Variant::TABLE)->nullOnDelete();
            $table->string(OrderItem::PRODUCT_NAME);
            $table->string(OrderItem::VARIANT_NAME)->nullable();
            $table->string(OrderItem::SKU, Variant::SKU_MAX_LENGTH);
            $table->unsignedInteger(OrderItem::UNIT_PRICE);
            $table->decimal(OrderItem::TAX_RATE, 5, 2)->nullable();
            $table->unsignedInteger(OrderItem::QUANTITY);
            $table->unsignedInteger(OrderItem::TOTAL);
            $table->timestamps();
        });

        Schema::create(OrderCounter::TABLE, static function (Blueprint $table): void {
            $table->id();
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->cascadeOnDelete();
            $table->unsignedSmallInteger(OrderCounter::YEAR);
            $table->unsignedInteger(OrderCounter::LAST_NUMBER)->default(0);
            $table->timestamps();
            $table->unique([Organization::FOREIGN_KEY, OrderCounter::YEAR]);
        });

        $history = app(History::class);
        $history->sync(Variant::TABLE);
        foreach (self::DATA_TABLES as $table) {
            $history->create($table);
            app(IdSlots::class)->reserve($table);
        }
        foreach (self::PLAIN_TABLES as $table) {
            $history->create($table);
        }
    }

    public function down(): void
    {
        $history = app(History::class);
        foreach ([OrderCounter::TABLE, OrderItem::TABLE, Order::TABLE, CartItem::TABLE, Cart::TABLE, DiscountCode::TABLE] as $table) {
            if (Schema::hasTable($table)) {
                $history->drop($table);
            }
            Schema::dropIfExists($table);
        }
        $history->dropTriggers(Variant::TABLE);
        Schema::table(Variant::TABLE, static function (Blueprint $table): void {
            $table->dropColumn(Variant::SAFETY_STOCK);
        });
        $history->sync(Variant::TABLE);
    }
};
