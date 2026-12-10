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

/**
 * Oferta w feedzie produktowym — jeden wariant: identyfikator (SKU), grupa wariantów (token produktu), tytuł, opis
 * tekstowy, adres strony, zdjęcia, dostępność (Feeds\FeedAvailability), cena i cena promocyjna brutto w groszach
 * (cena przed obniżką → `price`, bieżąca → `sale_price`), EAN, marka, ścieżka kategorii i waga w gramach.
 */
final readonly class FeedItem
{
    /**
     * @param list<string> $images pierwsze — główne
     * @param list<string> $categoryPath od korzenia
     */
    public function __construct(
        public string $id,
        public string $groupId,
        public string $title,
        public string $description,
        public string $link,
        public array $images,
        public FeedAvailability $availability,
        public int $price,
        public ?int $salePrice,
        public ?string $gtin,
        public string $brand,
        public array $categoryPath,
        public ?int $weight,
    ) {}
}
