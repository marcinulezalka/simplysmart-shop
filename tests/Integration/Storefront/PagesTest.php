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

use Simplysmart\Shop\Catalog\LocaleContent;
use Simplysmart\Shop\Enums\Icon;
use Simplysmart\Shop\Enums\SectionStyle;
use Simplysmart\Shop\Enums\SectionType;
use Simplysmart\Shop\Models\FooterColumn;
use Simplysmart\Shop\Models\Page;
use Simplysmart\Shop\Website\FooterLinkData;
use Simplysmart\Shop\Website\FooterManagement;
use Simplysmart\Shop\Website\PageData;
use Simplysmart\Shop\Website\PageManagement;
use Simplysmart\Shop\Website\SectionData;
use Simplysmart\Shop\Website\SectionItem;
use Simplysmart\Shop\Website\SectionManagement;

/**
 * Strony witryny z sekcji: strona główna na `/` (bez niej — strona zastępcza), sekcje w kolejności z pominięciem
 * ukrytych i pustych, teksty w języku witryny z językiem domyślnym w zapasie, strony pod `/strona/{slug}` (tylko
 * opublikowane, tylko organizacji witryny) i kolumny stopki z odnośnikami do stron i adresów.
 */
class PagesTest extends StorefrontTestCase
{
    public function test_without_a_home_page_the_placeholder_is_shown(): void
    {
        $this->get('/')->assertOk()->assertSee(text('shop::layout.storefront.soon'))
            ->assertSee(route('polygon.whistleblowing.create', ['organization' => $this->shop->token]), false);
    }

    public function test_the_home_page_renders_its_visible_sections_in_order(): void
    {
        $shoes = $this->category(['pl' => 'Buty']);
        $this->category(['pl' => 'Trampki'], $shoes);
        $hidden = $this->category(['pl' => 'Ukryta'], active: false);
        $this->product(['pl' => 'Sneakersy Trail'], 34900, [$shoes]);
        $this->product(['pl' => 'Płaszcz Nord'], 45900);
        $page = $this->page('Start', home: true);
        $this->section($page, SectionType::Hero, ['heading' => 'Nowa kolekcja', 'body' => 'Lato 2026', 'link_label' => 'Zobacz'], linkUrl: '/kategoria/buty');
        $this->section($page, SectionType::ProductGrid, ['heading' => 'Buty na lato', 'link_label' => 'Wszystkie'], categoryId: $shoes->id);
        $this->section($page, SectionType::CategoryTiles, ['heading' => 'Kategorie Buty'], categoryId: $shoes->id);
        $this->section($page, SectionType::ProductGrid, ['heading' => 'Z ukrytej'], categoryId: $hidden->id);
        $this->section($page, SectionType::Promo, ['heading' => 'Wyłączona promocja'], active: false);
        $this->section($page, SectionType::TrustBar, [], items: [new SectionItem(Icon::Delivery, ['pl' => 'Darmowa dostawa'], ['pl' => 'od 200 zł'])]);

        $this->get('/')->assertOk()
            ->assertSeeInOrder(['Nowa kolekcja', 'Lato 2026', 'Buty na lato', 'Sneakersy Trail', 'Kategorie Buty', 'Trampki', 'Darmowa dostawa', 'od 200 zł'])
            ->assertSee('href="/kategoria/buty"', false)
            ->assertSee('href="' . route('shop.storefront.category', ['slug' => 'buty']) . '"', false)
            ->assertDontSee('Płaszcz Nord')
            ->assertDontSee('Z ukrytej')
            ->assertDontSee('Wyłączona promocja');
    }

    public function test_texts_fall_back_to_the_default_language(): void
    {
        $page = $this->page('Start', home: true);
        $this->section($page, SectionType::Hero, ['heading' => 'Po polsku'], english: ['heading' => 'In English']);
        $this->section($page, SectionType::Promo, ['heading' => 'Tylko po polsku']);
        $this->app->setLocale('en');

        $this->get('/')->assertOk()->assertSee('In English')->assertDontSee('Po polsku')->assertSee('Tylko po polsku');
    }

    public function test_a_published_page_is_shown_under_its_slug_with_markdown_text(): void
    {
        $page = $this->page('Regulamin sklepu', lead: 'Zasady zakupów.');
        $this->section($page, SectionType::RichText, ['heading' => 'Postanowienia', 'body' => "Zakupy są **bezpieczne**.\n\n<script>alert(1)</script>"]);
        $this->page('Szkic', active: false);
        $foreign = $this->app->make(PageManagement::class)->create($this->organization('Inny sklep'), new PageData('Obca', true, false, 0, ['pl' => new LocaleContent('Obca strona')]));

        $this->get(route('shop.storefront.page', ['slug' => 'regulamin-sklepu']))->assertOk()
            ->assertSee('<h1', false)->assertSee('Regulamin sklepu')->assertSee('Zasady zakupów.')
            ->assertSee('<strong>bezpieczne</strong>', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('shop.storefront.page', ['slug' => 'szkic']))->assertNotFound();
        $this->get(route('shop.storefront.page', ['slug' => $foreign->translations()->value('slug')]))->assertNotFound();
    }

    public function test_the_footer_shows_columns_with_links_to_pages_and_addresses(): void
    {
        $terms = $this->page('Regulamin');
        $draft = $this->page('Szkic', active: false);
        $footer = $this->app->make(FooterManagement::class);
        $column = (new FooterColumn())->forceFill(['organization_id' => $this->shop->id]);
        $footer->saveColumn($column, ['pl' => 'Pomoc'], true, 0);
        $empty = (new FooterColumn())->forceFill(['organization_id' => $this->shop->id]);
        $footer->saveColumn($empty, ['pl' => 'Pusta kolumna'], true, 1);
        $footer->saveLink(new \Simplysmart\Shop\Models\FooterLink(), $column, new FooterLinkData(['pl' => 'Zasady'], $terms->id, null, true, 0));
        $footer->saveLink(new \Simplysmart\Shop\Models\FooterLink(), $column, new FooterLinkData(['pl' => 'Blog'], null, 'https://blog.example.com', true, 1));
        $footer->saveLink(new \Simplysmart\Shop\Models\FooterLink(), $column, new FooterLinkData(['pl' => 'Ukryty odnośnik'], null, '/x', false, 2));
        $footer->saveLink(new \Simplysmart\Shop\Models\FooterLink(), $empty, new FooterLinkData(['pl' => 'Do szkicu'], $draft->id, null, true, 0));

        $this->get(route('shop.storefront.search'))->assertOk()
            ->assertSeeInOrder(['Pomoc', 'Zasady', 'Blog'])
            ->assertSee('href="' . route('shop.storefront.page', ['slug' => 'regulamin']) . '"', false)
            ->assertSee('href="https://blog.example.com"', false)
            ->assertDontSee('Ukryty odnośnik')
            ->assertDontSee('Pusta kolumna');
    }

    private function page(string $title, bool $home = false, bool $active = true, ?string $lead = null): Page
    {
        return $this->app->make(PageManagement::class)->create($this->shop, new PageData($title, $active, $home, 0, ['pl' => new LocaleContent($title, null, $lead)]));
    }

    /**
     * @param array<string, string> $texts teksty w języku domyślnym
     * @param array<string, string> $english
     * @param list<SectionItem> $items
     */
    private function section(Page $page, SectionType $type, array $texts, ?int $categoryId = null, ?string $linkUrl = null, bool $active = true, array $english = [], array $items = []): void
    {
        $content = array_filter(['pl' => $texts, 'en' => $english]);
        $this->app->make(SectionManagement::class)->create($page, new SectionData($type, $active, SectionStyle::Brand, $categoryId, 8, null, $linkUrl, $content, $items));
    }
}
