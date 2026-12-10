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
use Simplysmart\Shop\Models\CatalogColumns;
use Simplysmart\Shop\Models\Category;
use Simplysmart\Shop\Models\FooterColumn;
use Simplysmart\Shop\Models\FooterLink;
use Simplysmart\Shop\Models\Page;
use Simplysmart\Shop\Models\PageSection;
use Simplysmart\Shop\Models\PageTranslation;

/**
 * Witryna z sekcji (etap 4) w organizacji: strony (`is_default` — strona główna), ich treść w językach (tytuł, slug,
 * wstęp, SEO), sekcje stron (rodzaj, wygląd, źródło produktów, odnośnik, teksty w językach w `content`, wyróżniki
 * w `items`) oraz kolumny stopki z odnośnikami (do strony albo adresu). Wszystkie tabele z historią i pulą id.
 */
return new class extends Migration {
    /** @var list<string> Tabele w kolejności tworzenia. */
    private const array TABLES = [
        Page::TABLE,
        PageTranslation::TABLE,
        PageSection::TABLE,
        FooterColumn::TABLE,
        FooterLink::TABLE,
    ];

    public function up(): void
    {
        Schema::create(Page::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            Columns::closing($table);
        });

        Schema::create(PageTranslation::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Page::FOREIGN_KEY)->constrained(Page::TABLE)->cascadeOnDelete();
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            $table->string(CatalogColumns::LOCALE, CatalogColumns::LOCALE_MAX_LENGTH);
            $table->string(CatalogColumns::SLUG, CatalogColumns::SLUG_MAX_LENGTH);
            $table->longText(CatalogColumns::DESCRIPTION)->nullable();
            $table->string(CatalogColumns::SEO_TITLE, CatalogColumns::SEO_TITLE_MAX_LENGTH)->nullable();
            $table->string(CatalogColumns::SEO_DESCRIPTION, CatalogColumns::SEO_DESCRIPTION_MAX_LENGTH)->nullable();
            Columns::closing($table);
            $table->unique([Page::FOREIGN_KEY, CatalogColumns::LOCALE]);
            $table->unique([Organization::FOREIGN_KEY, CatalogColumns::LOCALE, CatalogColumns::SLUG]);
        });

        Schema::create(PageSection::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Page::FOREIGN_KEY)->constrained(Page::TABLE)->cascadeOnDelete();
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            $table->string(PageSection::TYPE, 30);
            $table->string(PageSection::STYLE, 20);
            $table->foreignId(Category::FOREIGN_KEY)->nullable()->constrained(Category::TABLE)->nullOnDelete();
            $table->unsignedSmallInteger(PageSection::ITEM_LIMIT)->default(PageSection::DEFAULT_ITEM_LIMIT);
            $table->string(PageSection::PRODUCT_SORT, 20)->nullable();
            $table->string(PageSection::LINK_URL, PageSection::LINK_URL_MAX_LENGTH)->nullable();
            $table->json(PageSection::CONTENT)->nullable();
            $table->json(PageSection::ITEMS)->nullable();
            Columns::closing($table);
            $table->index([Page::FOREIGN_KEY, 'sort_order']);
        });

        Schema::create(FooterColumn::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            Columns::closing($table, i18n: true);
        });

        Schema::create(FooterLink::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(FooterColumn::FOREIGN_KEY)->constrained(FooterColumn::TABLE)->cascadeOnDelete();
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            $table->foreignId(Page::FOREIGN_KEY)->nullable()->constrained(Page::TABLE)->nullOnDelete();
            $table->string(FooterLink::URL, PageSection::LINK_URL_MAX_LENGTH)->nullable();
            Columns::closing($table, i18n: true);
        });

        foreach (self::TABLES as $table) {
            app(History::class)->create($table);
            app(IdSlots::class)->reserve($table);
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::TABLES) as $table) {
            if (Schema::hasTable($table)) {
                app(History::class)->drop($table);
            }

            Schema::dropIfExists($table);
        }
    }
};
