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

namespace Simplysmart\Shop\Feeds;

use XMLWriter;

/**
 * Feed Google Merchant Center (RSS 2.0 z przestrzenią `g:`), przyjmowany też przez katalog produktów Meta: oferta to
 * `item` z `g:id`, `g:item_group_id`, tytułem, opisem, odnośnikiem, zdjęciami, dostępnością, ceną (`123.45 PLN`),
 * ceną promocyjną, GTIN, marką, stanem (`new`), typem produktu (ścieżka kategorii) i wagą wysyłkową.
 */
final class GoogleFeed
{
    public const string NAMESPACE = 'http://base.google.com/ns/1.0';

    /**
     * @param list<FeedItem> $items
     */
    public static function xml(array $items, string $title, string $link, string $currency): string
    {
        $xml = new XMLWriter();
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('rss');
        $xml->writeAttribute('version', '2.0');
        $xml->writeAttribute('xmlns:g', self::NAMESPACE);
        $xml->startElement('channel');
        $xml->writeElement('title', $title);
        $xml->writeElement('link', $link);
        $xml->writeElement('description', $title);
        foreach ($items as $item) {
            $xml->startElement('item');
            $xml->writeElement('g:id', $item->id);
            $xml->writeElement('g:item_group_id', $item->groupId);
            $xml->writeElement('g:title', $item->title);
            $xml->writeElement('g:description', $item->description);
            $xml->writeElement('g:link', $item->link);
            foreach ($item->images as $index => $image) {
                $xml->writeElement($index === 0 ? 'g:image_link' : 'g:additional_image_link', $image);
            }
            $xml->writeElement('g:availability', $item->availability->value);
            $xml->writeElement('g:price', self::money($item->price, $currency));
            if ($item->salePrice !== null) {
                $xml->writeElement('g:sale_price', self::money($item->salePrice, $currency));
            }
            if ($item->gtin !== null) {
                $xml->writeElement('g:gtin', $item->gtin);
            } else {
                $xml->writeElement('g:mpn', $item->id);
            }
            $xml->writeElement('g:brand', $item->brand);
            $xml->writeElement('g:condition', 'new');
            if ($item->categoryPath !== []) {
                $xml->writeElement('g:product_type', implode(' > ', $item->categoryPath));
            }
            if ($item->weight !== null) {
                $xml->writeElement('g:shipping_weight', $item->weight . ' g');
            }
            $xml->endElement();
        }
        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }

    private static function money(int $cents, string $currency): string
    {
        return number_format($cents / 100, 2, '.', '') . ' ' . $currency;
    }
}
