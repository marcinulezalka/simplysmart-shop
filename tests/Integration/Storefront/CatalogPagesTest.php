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

namespace Simplysmart\Shop\Tests\Integration\Storefront;

use Simplysmart\Shop\Catalog\VariantData;
use Simplysmart\Shop\Catalog\VariantManagement;
use Simplysmart\Shop\Catalog\VariantPricing;
use Simplysmart\Shop\Inventory\Reservations;
use Simplysmart\Shop\Enums\ProductStatus;
use Simplysmart\Shop\Models\Variant;

/**
 * Witryna: lista kategorii z podkategoriami (tylko produkty widoczne organizacji sklepu), filtry cech i sortowanie,
 * wyszukiwarka, strona produktu z wyborem wariantu i ceną Omnibus, menu kategorii w nagłówku.
 */
class CatalogPagesTest extends StorefrontTestCase
{
    public function test_a_category_lists_visible_products_of_its_branch_only(): void
    {
        $clothes = $this->category(['pl' => 'Odzież', 'en' => 'Clothes']);
        $dresses = $this->category(['pl' => 'Sukienki'], $clothes);
        $hidden = $this->category(['pl' => 'Archiwum'], active: false);
        $this->product(['pl' => 'Sukienka Vera'], 19900, [$dresses], compareAtPrice: 24900);
        $this->product(['pl' => 'Bluzka Aria'], 12900, [$clothes]);
        $this->product(['pl' => 'Szkic projektu'], 1000, [$clothes], ProductStatus::Draft);
        $this->product(['pl' => 'Cudza sukienka'], 1000, [$this->category(['pl' => 'Odzież obca'], organization: $this->organization('Obcy'))], organization: $this->organization('Obcy 2'));

        $this->get('/kategoria/odziez')->assertOk()
            ->assertSee('Sukienka Vera')->assertSee('Bluzka Aria')->assertSee('-20%')
            ->assertDontSee('Szkic projektu')->assertDontSee('Cudza sukienka')
            ->assertSee('<link rel="canonical" href="' . route('shop.storefront.category', ['slug' => 'odziez']) . '">', false);
        $this->get('/kategoria/sukienki')->assertOk()->assertSee('Sukienka Vera')->assertDontSee('Bluzka Aria')->assertSee('Odzież');
        $this->get('/kategoria/' . $hidden->translations()->value('slug'))->assertNotFound();
        $this->get('/kategoria/brak')->assertNotFound();
    }

    public function test_filters_narrow_by_product_and_variant_features_and_sorting_orders_by_price(): void
    {
        $category = $this->category(['pl' => 'Buty']);
        $black = $this->featureValue('Kolor', 'Czarny', axis: false, color: '#111827');
        $white = $this->featureValue('Kolor', 'Biały', axis: false, color: '#f3f4f6');
        $size = $this->featureValue('Rozmiar', '42', axis: true);
        $this->product(['pl' => 'Botki Nord'], 30000, [$category], featureValueIds: [$black->id]);
        $this->product(['pl' => 'Sneakersy Aero'], 20000, [$category], featureValueIds: [$white->id]);
        $sandals = $this->product(['pl' => 'Sandały Sol'], 10000, [$category]);
        $this->stock($this->app->make(VariantManagement::class)->create($sandals, new VariantData('SOL-42', null, 11000, null, null, true, [$size->id])), 2);

        $this->get('/kategoria/buty')->assertSeeInOrder(['Botki Nord', 'Sandały Sol', 'Sneakersy Aero'])->assertSee('fill="#111827"', false)->assertSee('42');
        $this->get('/kategoria/buty?sort=cena-rosnaco')->assertSeeInOrder(['Sandały Sol', 'Sneakersy Aero', 'Botki Nord']);
        $this->get('/kategoria/buty?sort=cena-malejaco')->assertSeeInOrder(['Botki Nord', 'Sneakersy Aero', 'Sandały Sol']);
        $this->get('/kategoria/buty?' . http_build_query(['f' => [$black->token, $white->token]]))->assertSee('Botki Nord')->assertSee('Sneakersy Aero')->assertDontSee('Sandały Sol');
        $this->get('/kategoria/buty?' . http_build_query(['f' => [$size->token]]))->assertSee('Sandały Sol')->assertDontSee('Botki Nord')->assertSee('noindex', false);
    }

    public function test_search_finds_products_by_name_or_sku(): void
    {
        $this->product(['pl' => 'Płaszcz wełniany', 'en' => 'Wool coat'], 45900);
        $this->product(['pl' => 'Kardigan'], 13900);

        $this->get('/szukaj')->assertOk()->assertSee('Wpisz nazwę produktu');
        $this->get('/szukaj?q=wełn')->assertSee('Płaszcz wełniany')->assertDontSee('Kardigan');
        $this->get('/szukaj?q=coat')->assertSee('Płaszcz wełniany');
        $this->get('/szukaj?q=KAR-13900')->assertSee('Kardigan')->assertDontSee('Płaszcz');
        $this->get('/szukaj?q=100%25')->assertOk()->assertSee('Brak produktów');
    }

    public function test_the_product_page_starts_with_the_cheapest_variant_and_shows_the_lowest_price_before_a_discount(): void
    {
        $category = $this->category(['pl' => 'Koszule']);
        $small = $this->featureValue('Rozmiar', 'S', axis: true);
        $large = $this->featureValue('Rozmiar', 'L', axis: true);
        $product = $this->product(['pl' => 'Koszula lniana', 'en' => 'Linen shirt'], 15000, [$category], description: "**Len** z Polski\n\n<script>alert(1)</script>");
        $first = Variant::query()->sole();
        $variants = $this->app->make(VariantManagement::class);
        $variants->update($first, new VariantData($first->sku, null, 15000, null, null, true, [$small->id]));
        $largeVariant = $variants->create($product, new VariantData('KOS-L', null, 16000, null, null, true, [$large->id]));
        $this->stock($largeVariant, 1);
        $this->travel(10)->days();
        $this->app->make(VariantPricing::class)->set($largeVariant, 12000, 16000);

        $this->get('/produkt/koszula-lniana')->assertOk()
            ->assertSee('Koszula lniana')->assertSee('KOS-L')->assertSee('Oszczędzasz 40,00')
            ->assertSee('Najniższa cena z 30 dni przed obniżką: 160,00')
            ->assertSee('<strong>Len</strong> z Polski', false)->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('?wariant=' . $first->token, false);
        $this->get('/produkt/koszula-lniana?wariant=' . $first->token)->assertOk()
            ->assertSee($first->sku)->assertSee('150,00')->assertDontSee('Najniższa cena z 30 dni');
        $this->get('/produkt/linen-shirt')->assertNotFound();
        $this->app->setLocale('en');
        $this->get('/produkt/linen-shirt')->assertOk()->assertSee('Linen shirt');
        $this->app->setLocale('pl');
        $product->forceFill(['status' => ProductStatus::Archived])->save();
        $this->get('/produkt/koszula-lniana')->assertNotFound();
    }

    public function test_the_header_has_search_and_a_category_menu_with_subcategories(): void
    {
        $women = $this->category(['pl' => 'Kobieta']);
        $clothes = $this->category(['pl' => 'Odzież damska'], $women);
        $this->category(['pl' => 'Sukienki maxi'], $clothes);
        $this->category(['pl' => 'Ukryta gałąź'], $women, active: false);

        $this->get('/')->assertOk()
            ->assertSee('action="' . route('shop.storefront.search') . '"', false)
            ->assertSeeInOrder(['Kobieta', 'Odzież damska', 'Sukienki maxi'])
            ->assertDontSee('Ukryta gałąź');
    }

    public function test_stock_decides_availability_on_cards_and_the_product_page(): void
    {
        $category = $this->category(['pl' => 'Czapki']);
        $this->product(['pl' => 'Czapka Nord'], 5000, [$category], stock: 0);
        $backorder = $this->product(['pl' => 'Czapka Szyta'], 9000, [$category], stock: 0);
        $backorder->variants()->firstOrFail()->forceFill(['allow_backorder' => true])->save();
        $reserved = $this->product(['pl' => 'Czapka Ostatnia'], 7000, [$category], stock: 1);
        $this->app->make(Reservations::class)->reserve($reserved->variants()->firstOrFail(), 1, 'koszyk-1');

        $this->get('/kategoria/czapki')->assertSeeInOrder(['Niedostępny', 'Czapka Nord', 'Niedostępny', 'Czapka Ostatnia', 'Czapka Szyta']);
        $this->get('/produkt/czapka-nord')->assertOk()->assertSee('Niedostępny');
        $this->get('/produkt/czapka-szyta')->assertOk()->assertSee('Na zamówienie');

        $this->travel(31)->minutes();
        $this->get('/produkt/czapka-ostatnia')->assertOk()->assertSee('Dostępny');
    }
}
