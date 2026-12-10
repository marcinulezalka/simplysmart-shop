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
use Simplysmart\Shop\Models\CategoryTranslation;

/**
 * Sekcja „Kategorie” panelu: drzewo w bieżącej organizacji, treść i slug w językach sklepu, ochrona przed cyklem
 * i usunięciem gałęzi, uprawnienia i izolacja organizacji.
 */
class CategoriesTest extends AdminTestCase
{
    public function test_staff_with_catalog_manage_creates_a_category_with_content_in_each_language(): void
    {
        $this->signInWithRole('content');

        $this->post(route('shop_admin.catalog.categories.store'), [
            'name' => 'Sukienki robocze',
            'is_active' => '1',
            'content' => [
                'pl' => ['name' => 'Sukienki letnie', 'seo_title' => 'Sukienki na lato'],
                'en' => ['name' => 'Summer dresses'],
            ],
        ])->assertRedirect(route('shop_admin.catalog.categories.index'));

        $category = Category::query()->sole();
        $this->assertSame($this->organization->id, $category->organization_id);
        $this->assertSame(['en' => 'summer-dresses', 'pl' => 'sukienki-letnie'], CategoryTranslation::query()->orderBy('locale')->pluck('slug', 'locale')->all());

        $this->get(route('shop_admin.catalog.categories.index'))->assertOk()->assertSee('Sukienki letnie')->assertSee('/sukienki-letnie');
    }

    public function test_slugs_stay_unique_and_an_empty_translation_removes_the_language(): void
    {
        $this->signInWithRole('content');
        $content = ['pl' => ['name' => 'Buty'], 'en' => ['name' => 'Shoes']];
        $this->post(route('shop_admin.catalog.categories.store'), ['name' => 'A', 'content' => $content]);
        $this->post(route('shop_admin.catalog.categories.store'), ['name' => 'B', 'content' => $content]);
        $second = Category::query()->where('name', 'B')->sole();

        $this->assertSame('buty-2', $second->translations()->where('locale', 'pl')->value('slug'));

        $this->put(route('shop_admin.catalog.categories.update', ['category' => $second->token]), ['name' => 'B', 'content' => ['pl' => ['name' => 'Buty']]])->assertRedirect();

        $this->assertSame(['pl'], $second->translations()->pluck('locale')->all());
    }

    public function test_a_category_cannot_be_moved_under_its_own_subcategory_nor_deleted_with_children(): void
    {
        $this->signInWithRole('content');
        $this->post(route('shop_admin.catalog.categories.store'), ['name' => 'Odzież', 'content' => ['pl' => ['name' => 'Odzież']]]);
        $parent = Category::query()->sole();
        $this->post(route('shop_admin.catalog.categories.store'), ['name' => 'Sukienki', 'parent' => $parent->token, 'content' => ['pl' => ['name' => 'Sukienki']]]);
        $child = Category::query()->where('name', 'Sukienki')->sole();

        $this->assertSame($parent->id, $child->parent_id);

        $this->put(route('shop_admin.catalog.categories.update', ['category' => $parent->token]), ['name' => 'Odzież', 'parent' => $child->token, 'content' => ['pl' => ['name' => 'Odzież']]])
            ->assertSessionHasErrors('parent');
        $this->delete(route('shop_admin.catalog.categories.destroy', ['category' => $parent->token]))->assertSessionHasErrors('category');

        $this->delete(route('shop_admin.catalog.categories.destroy', ['category' => $child->token]))->assertRedirect();
        $this->assertSoftDeleted($child);
    }

    public function test_support_sees_categories_but_cannot_change_them(): void
    {
        $this->signInWithRole('support');

        $this->get(route('shop_admin.catalog.categories.index'))->assertOk()->assertDontSee('action="' . route('shop_admin.catalog.categories.store') . '"', false);
        $this->post(route('shop_admin.catalog.categories.store'), ['name' => 'X', 'content' => ['pl' => ['name' => 'X']]])->assertForbidden();
    }

    public function test_another_organizations_category_is_not_found(): void
    {
        $other = $this->organization('Inny sklep');
        $foreign = (new Category())->forceFill(['name' => 'Cudza', 'organization_id' => $other->id]);
        $foreign->save();
        $this->signInWithRole('content');

        $this->get(route('shop_admin.catalog.categories.index'))->assertDontSee('Cudza');
        $this->delete(route('shop_admin.catalog.categories.destroy', ['category' => $foreign->token]))->assertNotFound();
    }
}
