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

namespace Simplysmart\Shop\Tests\Integration\Admin;

use Simplysmart\Shop\Models\Category;
use Simplysmart\Shop\Models\FooterColumn;
use Simplysmart\Shop\Models\FooterLink;
use Simplysmart\Shop\Models\Page;
use Simplysmart\Shop\Models\PageSection;

/**
 * Sekcje „Strony” i „Stopka” panelu (`website.manage`): strona z treścią i jedną stroną główną w organizacji, sekcje
 * (walidacja nagłówka banera, kategoria z organizacji, przesuwanie, usuwanie), kolumny i odnośniki stopki (strona albo
 * bezpieczny adres) i dostęp tylko dla ról z uprawnieniem.
 */
class WebsiteScreensTest extends AdminTestCase
{
    public function test_content_creates_a_home_page_with_sections_and_reorders_them(): void
    {
        $this->signInWithRole('content');
        $category = (new Category())->forceFill(['name' => 'Buty', 'organization_id' => $this->organization->id]);
        $category->save();

        $this->post(route('shop_admin.website.pages.store'), ['name' => 'Start', 'is_active' => '1', 'is_default' => '1', 'content' => ['pl' => ['name' => 'Witaj w sklepie']]])
            ->assertSessionHasNoErrors();
        $page = Page::query()->sole();
        $edit = route('shop_admin.website.pages.edit', ['page' => $page->token]);
        $store = route('shop_admin.website.pages.sections.store', ['page' => $page->token]);

        $this->post($store, ['type' => 'hero', 'style' => 'brand', 'is_active' => '1'])->assertSessionHasErrors('texts.pl.heading');
        $this->post($store, ['type' => 'hero', 'style' => 'dark', 'is_active' => '1', 'link_url' => '//evil.example', 'texts' => ['pl' => ['heading' => 'Lato']]])
            ->assertSessionHasErrors('link_url');
        $this->post($store, ['type' => 'hero', 'style' => 'dark', 'is_active' => '1', 'link_url' => '/kategoria/buty', 'texts' => ['pl' => ['heading' => 'Lato', 'link_label' => 'Zobacz']]])
            ->assertRedirect($edit);
        $this->post($store, ['type' => 'product-grid', 'style' => 'brand', 'is_active' => '1', 'category' => $category->token, 'item_limit' => 4, 'product_sort' => 'cena-rosnaco', 'texts' => ['pl' => ['heading' => 'Buty']]])
            ->assertSessionHasNoErrors();
        $this->post($store, ['type' => 'trust-bar', 'style' => 'brand', 'is_active' => '1', 'items' => [['icon' => 'truck-delivery', 'title' => ['pl' => 'Darmowa dostawa'], 'text' => ['pl' => 'od 200 zł']], ['icon' => 'gift', 'title' => ['pl' => '']]]])
            ->assertSessionHasNoErrors();

        [$hero, $grid, $trust] = PageSection::query()->orderBy('sort_order')->get()->all();
        $this->assertSame($category->id, $grid->category_id);
        $this->assertSame([['icon' => 'truck-delivery', 'title' => ['pl' => 'Darmowa dostawa'], 'text' => ['pl' => 'od 200 zł']]], $trust->items);
        $this->assertSame('Lato', $hero->text('heading', 'pl', 'pl'));

        $this->post(route('shop_admin.website.pages.sections.move', ['section' => $trust->token]), ['direction' => 'up'])->assertRedirect($edit);
        $this->assertSame([$hero->id, $trust->id, $grid->id], PageSection::query()->orderBy('sort_order')->pluck('id')->all());

        $this->delete(route('shop_admin.website.pages.sections.destroy', ['section' => $hero->token]))->assertRedirect($edit);
        $this->get($edit)->assertOk()->assertSee('Wyróżniki')->assertSee('Buty')->assertDontSee('Lato');
        $this->get(route('shop_admin.website.pages.index'))->assertOk()->assertSee('Witaj w sklepie')->assertSee('strona główna');
    }

    public function test_one_home_page_per_organization_and_the_home_page_cannot_be_deleted(): void
    {
        $this->signInWithRole('content');
        $this->post(route('shop_admin.website.pages.store'), ['name' => 'Start', 'is_default' => '1', 'content' => ['pl' => ['name' => 'Start']]]);
        $this->post(route('shop_admin.website.pages.store'), ['name' => 'Nowa', 'is_default' => '1', 'content' => ['pl' => ['name' => 'Nowa']]]);
        [$first, $second] = Page::query()->orderBy('id')->get()->all();

        $this->assertFalse($first->is_default);
        $this->assertTrue($second->is_default);
        $this->delete(route('shop_admin.website.pages.destroy', ['page' => $second->token]))->assertSessionHasErrors('page');
        $this->delete(route('shop_admin.website.pages.destroy', ['page' => $first->token]))->assertRedirect(route('shop_admin.website.pages.index'));
        $this->assertSoftDeleted($first);
    }

    public function test_sections_reject_another_organizations_category_and_page(): void
    {
        $other = $this->organization('Inny sklep');
        $foreignCategory = (new Category())->forceFill(['name' => 'Obce', 'organization_id' => $other->id]);
        $foreignCategory->save();
        $foreignPage = (new Page())->forceFill(['name' => 'Obca', 'organization_id' => $other->id]);
        $foreignPage->save();
        $this->signInWithRole('content');
        $this->post(route('shop_admin.website.pages.store'), ['name' => 'Start', 'content' => ['pl' => ['name' => 'Start']]]);
        $page = Page::query()->where('organization_id', $this->organization->id)->sole();

        $this->post(route('shop_admin.website.pages.sections.store', ['page' => $page->token]), ['type' => 'category-tiles', 'style' => 'brand', 'category' => $foreignCategory->token])
            ->assertSessionHasErrors('category');
        $this->get(route('shop_admin.website.pages.edit', ['page' => $foreignPage->token]))->assertNotFound();
    }

    public function test_footer_columns_and_links(): void
    {
        $this->signInWithRole('content');
        $this->post(route('shop_admin.website.pages.store'), ['name' => 'Regulamin', 'is_active' => '1', 'content' => ['pl' => ['name' => 'Regulamin']]]);
        $page = Page::query()->sole();

        $this->post(route('shop_admin.website.footer.columns.store'), ['names' => ['pl' => 'Pomoc', 'en' => 'Help'], 'is_active' => '1'])->assertSessionHasNoErrors();
        $column = FooterColumn::query()->sole();
        $links = route('shop_admin.website.footer.links.store', ['column' => $column->token]);

        $this->post($links, ['names' => ['pl' => 'Pusty']])->assertSessionHasErrors('url');
        $this->post($links, ['names' => ['pl' => 'Zły'], 'url' => 'javascript:alert(1)'])->assertSessionHasErrors('url');
        $this->post($links, ['names' => ['pl' => 'Regulamin'], 'page' => $page->token, 'url' => '/ignorowany', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->post($links, ['names' => ['pl' => 'Blog'], 'url' => 'https://blog.example.com', 'is_active' => '1'])->assertSessionHasNoErrors();

        $this->assertSame([[$page->id, null], [null, 'https://blog.example.com']], FooterLink::query()->orderBy('id')->get()->map(fn (FooterLink $link): array => [$link->page_id, $link->url])->all());
        $this->assertSame(['pl' => 'Pomoc', 'en' => 'Help'], $column->refresh()->json_i18n);
        $this->get(route('shop_admin.website.footer.index'))->assertOk()->assertSee('Pomoc')->assertSee('https://blog.example.com');

        $this->delete(route('shop_admin.website.footer.columns.destroy', ['column' => $column->token]))->assertSessionHasNoErrors();
        $this->assertSame(0, FooterLink::query()->count());
    }

    public function test_only_roles_with_website_manage_open_the_website_screens(): void
    {
        $this->signInWithRole('warehouse');

        $this->get(route('shop_admin.website.pages.index'))->assertForbidden();
        $this->get(route('shop_admin.website.footer.index'))->assertForbidden();
        $this->post(route('shop_admin.website.pages.store'), ['name' => 'X'])->assertForbidden();
    }
}
