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
 * Feed Ceneo (`offers`, wersja 1): oferta `o` z identyfikatorem (SKU), adresem, ceną brutto, dostępnością (`avail` —
 * Feeds\FeedAvailability::ceneo()) i wagą w kg, a w niej kategoria (ścieżka `A/B`), nazwa, zdjęcia, opis i atrybuty
 * (EAN, producent). Oferty niedostępne są pomijane — Ceneo pokazuje tylko te, które można kupić.
 */
final class CeneoFeed
{
    /**
     * @param list<FeedItem> $items
     */
    public static function xml(array $items): string
    {
        $xml = new XMLWriter();
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('offers');
        $xml->writeAttribute('xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $xml->writeAttribute('version', '1');
        $xml->startElement('group');
        $xml->writeAttribute('name', 'other');
        foreach ($items as $item) {
            if ($item->availability === FeedAvailability::OutOfStock) {
                continue;
            }
            $xml->startElement('o');
            $xml->writeAttribute('id', $item->id);
            $xml->writeAttribute('url', $item->link);
            $xml->writeAttribute('price', number_format(($item->salePrice ?? $item->price) / 100, 2, '.', ''));
            $xml->writeAttribute('avail', (string) $item->availability->ceneo());
            if ($item->weight !== null) {
                $xml->writeAttribute('weight', number_format($item->weight / 1000, 3, '.', ''));
            }
            $xml->startElement('cat');
            $xml->writeCdata(implode('/', $item->categoryPath));
            $xml->endElement();
            $xml->startElement('name');
            $xml->writeCdata($item->title);
            $xml->endElement();
            if ($item->images !== []) {
                $xml->startElement('imgs');
                foreach ($item->images as $index => $image) {
                    $xml->startElement($index === 0 ? 'main' : 'i');
                    $xml->writeAttribute('url', $image);
                    $xml->endElement();
                }
                $xml->endElement();
            }
            $xml->startElement('desc');
            $xml->writeCdata($item->description);
            $xml->endElement();
            $xml->startElement('attrs');
            foreach (array_filter(['Producent' => $item->brand, 'EAN' => $item->gtin, 'Kod_producenta' => $item->id]) as $name => $value) {
                $xml->startElement('a');
                $xml->writeAttribute('name', $name);
                $xml->writeCdata((string) $value);
                $xml->endElement();
            }
            $xml->endElement();
            $xml->endElement();
        }
        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }
}
