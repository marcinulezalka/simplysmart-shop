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

namespace Simplysmart\Shop\Tests\Integration\Feeds;

use Simplysmart\Shop\Feeds\GoogleFeed;
use Simplysmart\Shop\Http\Controllers\Storefront\FeedController;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Tests\Integration\Storefront\StorefrontTestCase;

/**
 * Feedy produktowe: Google Merchant i Meta (RSS z `g:`) w języku sklepu — oferta na wariant z ceną i ceną promocyjną,
 * dostępnością, EAN, ścieżką kategorii i odnośnikiem; nieznany język — 404; Ceneo bez ofert niedostępnych, z ceną
 * bieżącą i kodem dostępności.
 */
class FeedsTest extends StorefrontTestCase
{
    public function test_google_and_meta_list_every_variant_with_prices_and_availability(): void
    {
        $shoes = $this->category(['pl' => 'Buty', 'en' => 'Shoes']);
        $sneakers = $this->category(['pl' => 'Sneakersy', 'en' => 'Sneakers'], $shoes);
        $jacket = $this->product(['pl' => 'Kurtka', 'en' => 'Jacket'], 25000, [$sneakers], compareAtPrice: 30000);
        $jacket->variants()->firstOrFail()->forceFill(['ean' => '5901234123457', 'weight' => 1200])->save();
        $this->product(['pl' => 'Czapka'], 4900, stock: 0);

        $response = $this->get(route(FeedController::GOOGLE, ['locale' => 'en']))->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $items = $this->items((string) $response->getContent());

        $this->assertCount(2, $items);
        $byId = [];
        foreach ($items as $item) {
            $byId[(string) $item->id] = $item;
        }
        $jacketItem = $byId['KUR-25000'];
        $this->assertSame(['Jacket', '300.00 PLN', '250.00 PLN', 'in_stock', '5901234123457', 'Shoes > Sneakers', '1200 g'], [
            (string) $jacketItem->title, (string) $jacketItem->price, (string) $jacketItem->sale_price, (string) $jacketItem->availability,
            (string) $jacketItem->gtin, (string) $jacketItem->product_type, (string) $jacketItem->shipping_weight,
        ]);
        $this->assertStringEndsWith('/produkt/jacket', (string) $jacketItem->link);
        $this->assertSame(['Czapka', 'out_of_stock', 'Sklep witryny'], [(string) $byId['CZA-4900']->title, (string) $byId['CZA-4900']->availability, (string) $byId['CZA-4900']->brand]);

        $this->get(route(FeedController::META, ['locale' => 'pl']))->assertOk()->assertSee('Kurtka');
        $this->get(route(FeedController::GOOGLE, ['locale' => 'de']))->assertNotFound();
    }

    public function test_ceneo_skips_unavailable_offers_and_uses_the_current_price(): void
    {
        $this->product(['pl' => 'Kurtka'], 25000, compareAtPrice: 30000);
        $this->product(['pl' => 'Czapka'], 4900, stock: 0);
        $backorder = $this->product(['pl' => 'Szalik'], 3900, stock: 0)->variants()->firstOrFail();
        $this->assertInstanceOf(Variant::class, $backorder);
        $backorder->forceFill(['allow_backorder' => true])->save();

        $xml = simplexml_load_string((string) $this->get(route(FeedController::CENEO))->assertOk()->getContent());
        $this->assertNotFalse($xml);
        $offers = $xml->group->o;

        $this->assertCount(2, $offers);
        $this->assertSame([['KUR-25000', '250.00', '1'], ['SZA-3900', '39.00', '99']], array_map(
            static fn($offer): array => [(string) $offer['id'], (string) $offer['price'], (string) $offer['avail']],
            iterator_to_array($offers, false),
        ));
        $this->assertSame('Kurtka', (string) $offers[0]->name);
    }

    /**
     * @return list<\SimpleXMLElement>
     */
    private function items(string $content): array
    {
        $xml = simplexml_load_string($content);
        $this->assertNotFalse($xml);
        $items = [];
        foreach ($xml->channel->item as $item) {
            $items[] = $item->children(GoogleFeed::NAMESPACE);
        }

        return $items;
    }
}
