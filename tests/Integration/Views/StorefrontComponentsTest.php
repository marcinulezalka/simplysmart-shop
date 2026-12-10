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

namespace Simplysmart\Shop\Tests\Integration\Views;

use Simplysmart\Polygon\Tests\Support\ZonePackageTestCase;

/**
 * Komponenty witryny strefy `shop` (`<x-shop::…>`, design system Emerald & Ink z demo2): karta produktu i nagłówek.
 */
class StorefrontComponentsTest extends ZonePackageTestCase
{
    public function test_the_product_card_shows_the_badge_the_old_price_and_a_placeholder_without_a_photo(): void
    {
        $this->blade('<x-shop::product-card name="Sukienka lniana" href="/produkt/sukienka" price="189,00 zł" old-price="249,00 zł" badge="-25%" meta="Len, 3 kolory" />')
            ->assertSee('href="/produkt/sukienka"', false)
            ->assertSee('Sukienka lniana')
            ->assertSee('Len, 3 kolory')
            ->assertSee('189,00 zł')
            ->assertSeeInOrder(['<del', text('shop::layout.product.old_price'), '249,00 zł', '</del>'], false)
            ->assertSee('-25%')
            ->assertSee(text('shop::layout.product.no_photo'))
            ->assertDontSee('<img', false);
    }

    public function test_the_product_card_shows_the_photo_with_the_product_name_as_its_alternative_text(): void
    {
        $this->blade('<x-shop::product-card name="Sukienka lniana" href="/produkt/sukienka" price="189,00 zł" image="/media/sukienka.jpg" />')
            ->assertSee('<img class="h-full w-full object-cover" src="/media/sukienka.jpg" alt="Sukienka lniana"', false)
            ->assertDontSee(text('shop::layout.product.no_photo'))
            ->assertDontSee('<del', false);
    }

    public function test_the_header_sends_a_guest_to_the_login_screen(): void
    {
        $this->blade('<x-shop::header />')
            ->assertSee('href="' . route('shop.auth.login') . '"', false)
            ->assertSee(text('shop::layout.header.sign_in'))
            ->assertSee('<svg', false);
    }
}
