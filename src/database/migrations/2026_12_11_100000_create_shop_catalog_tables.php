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
use Simplysmart\Polygon\Models\Dictionaries\TaxRate;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\CatalogColumns;
use Simplysmart\Shop\Models\Category;
use Simplysmart\Shop\Models\CategoryTranslation;
use Simplysmart\Shop\Models\Feature;
use Simplysmart\Shop\Models\FeatureValue;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Models\ProductImage;
use Simplysmart\Shop\Models\ProductTranslation;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Models\VariantPrice;

/**
 * Katalog (etap 2) w organizacji: drzewo kategorii, cechy z wartościami, produkty z treścią w językach sklepu, warianty
 * z cenami w groszach i okresami cen (Omnibus), zdjęcia. Każda tabela z historią; tabele z kolumnami standardowymi
 * także z pulą id. Tabele łączące (kategorie produktu, wartości cech produktu i wariantu) bez kolumn standardowych.
 */
return new class extends Migration {
    /** @var list<string> Tabele z kolumnami standardowymi, w kolejności tworzenia. */
    private const array DATA_TABLES = [
        Category::TABLE,
        CategoryTranslation::TABLE,
        Feature::TABLE,
        FeatureValue::TABLE,
        Product::TABLE,
        ProductTranslation::TABLE,
        Variant::TABLE,
        ProductImage::TABLE,
    ];

    /** @var list<string> Tabele bez kolumn standardowych (łączące i okresy cen). */
    private const array PLAIN_TABLES = [
        Product::CATEGORY_PIVOT,
        FeatureValue::PRODUCT_PIVOT,
        FeatureValue::VARIANT_PIVOT,
        VariantPrice::TABLE,
    ];

    public function up(): void
    {
        Schema::create(Category::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            Columns::closing($table);
        });

        Schema::create(CategoryTranslation::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Category::FOREIGN_KEY)->constrained(Category::TABLE)->cascadeOnDelete();
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            self::content($table);
            Columns::closing($table);
            $table->unique([Category::FOREIGN_KEY, CatalogColumns::LOCALE]);
            $table->unique([Organization::FOREIGN_KEY, CatalogColumns::LOCALE, CatalogColumns::SLUG]);
        });

        Schema::create(Feature::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            $table->string(CatalogColumns::CODE, CatalogColumns::CODE_MAX_LENGTH);
            $table->boolean(Feature::IS_FILTERABLE)->default(false);
            $table->boolean(Feature::IS_VARIANT_AXIS)->default(false);
            Columns::closing($table, i18n: true);
            $table->unique([Organization::FOREIGN_KEY, CatalogColumns::CODE]);
        });

        Schema::create(FeatureValue::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Feature::FOREIGN_KEY)->constrained(Feature::TABLE)->cascadeOnDelete();
            $table->string(CatalogColumns::CODE, CatalogColumns::CODE_MAX_LENGTH);
            $table->string(FeatureValue::COLOR, 7)->nullable();
            Columns::closing($table, i18n: true);
            $table->unique([Feature::FOREIGN_KEY, CatalogColumns::CODE]);
        });

        Schema::create(Product::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            $table->foreignId(Product::TAX_RATE_ID)->constrained((new TaxRate())->getTable())->restrictOnDelete();
            $table->foreignId(Category::FOREIGN_KEY)->nullable()->constrained(Category::TABLE)->nullOnDelete();
            Columns::closing($table);
        });

        Schema::create(ProductTranslation::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Product::FOREIGN_KEY)->constrained(Product::TABLE)->cascadeOnDelete();
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            self::content($table);
            $table->string(ProductTranslation::SHORT_DESCRIPTION, ProductTranslation::SHORT_DESCRIPTION_MAX_LENGTH)->nullable();
            Columns::closing($table);
            $table->unique([Product::FOREIGN_KEY, CatalogColumns::LOCALE]);
            $table->unique([Organization::FOREIGN_KEY, CatalogColumns::LOCALE, CatalogColumns::SLUG]);
        });

        Schema::create(Variant::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Product::FOREIGN_KEY)->constrained(Product::TABLE)->cascadeOnDelete();
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            $table->string(Variant::SKU, Variant::SKU_MAX_LENGTH);
            $table->string(Variant::EAN, Variant::EAN_MAX_LENGTH)->nullable();
            $table->unsignedInteger(CatalogColumns::PRICE)->default(0);
            $table->unsignedInteger(Variant::COMPARE_AT_PRICE)->nullable();
            $table->unsignedInteger(Variant::WEIGHT)->nullable();
            Columns::closing($table);
            $table->unique([Organization::FOREIGN_KEY, Variant::SKU]);
        });

        Schema::create(VariantPrice::TABLE, static function (Blueprint $table): void {
            $table->id();
            $table->foreignId(Variant::FOREIGN_KEY)->constrained(Variant::TABLE)->cascadeOnDelete();
            $table->unsignedInteger(CatalogColumns::PRICE);
            $table->timestamp(VariantPrice::STARTS_AT);
            $table->timestamp(VariantPrice::ENDS_AT)->nullable();
            $table->timestamps();
            $table->index([Variant::FOREIGN_KEY, VariantPrice::STARTS_AT]);
        });

        Schema::create(ProductImage::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Product::FOREIGN_KEY)->constrained(Product::TABLE)->cascadeOnDelete();
            $table->foreignId(Variant::FOREIGN_KEY)->nullable()->constrained(Variant::TABLE)->nullOnDelete();
            $table->string(ProductImage::PATH);
            $table->unsignedInteger(ProductImage::WIDTH);
            $table->unsignedInteger(ProductImage::HEIGHT);
            Columns::closing($table, i18n: true);
        });

        Schema::create(Product::CATEGORY_PIVOT, static function (Blueprint $table): void {
            $table->id();
            $table->foreignId(Category::FOREIGN_KEY)->constrained(Category::TABLE)->cascadeOnDelete();
            $table->foreignId(Product::FOREIGN_KEY)->constrained(Product::TABLE)->cascadeOnDelete();
            $table->integer('sort_order')->default(0);
            $table->unique([Category::FOREIGN_KEY, Product::FOREIGN_KEY]);
        });

        Schema::create(FeatureValue::PRODUCT_PIVOT, static function (Blueprint $table): void {
            $table->id();
            $table->foreignId(FeatureValue::FOREIGN_KEY)->constrained(FeatureValue::TABLE)->cascadeOnDelete();
            $table->foreignId(Product::FOREIGN_KEY)->constrained(Product::TABLE)->cascadeOnDelete();
            $table->unique([FeatureValue::FOREIGN_KEY, Product::FOREIGN_KEY]);
        });

        Schema::create(FeatureValue::VARIANT_PIVOT, static function (Blueprint $table): void {
            $table->id();
            $table->foreignId(FeatureValue::FOREIGN_KEY)->constrained(FeatureValue::TABLE)->cascadeOnDelete();
            $table->foreignId(Variant::FOREIGN_KEY)->constrained(Variant::TABLE)->cascadeOnDelete();
            $table->unique([FeatureValue::FOREIGN_KEY, Variant::FOREIGN_KEY]);
        });

        foreach ([...self::DATA_TABLES, ...self::PLAIN_TABLES] as $table) {
            app(History::class)->create($table);
        }

        foreach (self::DATA_TABLES as $table) {
            app(IdSlots::class)->reserve($table);
        }
    }

    public function down(): void
    {
        foreach (array_reverse([...self::DATA_TABLES, ...self::PLAIN_TABLES]) as $table) {
            if (Schema::hasTable($table)) {
                app(History::class)->drop($table);
            }
        }

        foreach ([...self::PLAIN_TABLES, ...array_reverse(self::DATA_TABLES)] as $table) {
            Schema::dropIfExists($table);
        }
    }

    /**
     * Kolumny treści w języku (kategoria, produkt): kod języka, slug, opis, SEO; nazwę na witrynie daje `name`.
     */
    private static function content(Blueprint $table): void
    {
        $table->string(CatalogColumns::LOCALE, CatalogColumns::LOCALE_MAX_LENGTH);
        $table->string(CatalogColumns::SLUG, CatalogColumns::SLUG_MAX_LENGTH);
        $table->longText(CatalogColumns::DESCRIPTION)->nullable();
        $table->string(CatalogColumns::SEO_TITLE, CatalogColumns::SEO_TITLE_MAX_LENGTH)->nullable();
        $table->string(CatalogColumns::SEO_DESCRIPTION, CatalogColumns::SEO_DESCRIPTION_MAX_LENGTH)->nullable();
    }
};
