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

namespace Simplysmart\Shop\Storefront;

use Simplysmart\Shop\Enums\Icon;
use Simplysmart\Shop\Enums\SectionStyle;
use Simplysmart\Shop\Enums\SectionType;

/**
 * Sekcja strony gotowa do widoku `shop::storefront.sections.<rodzaj>`: teksty w języku witryny (`html` — tekst
 * Markdown sekcji tekstowej po RichText polygonu), przycisk, karty produktów, kafle kategorii i wyróżniki paska.
 */
final readonly class SectionBlock
{
    /**
     * @param list<ProductCard> $cards
     * @param list<MenuItem> $tiles
     * @param list<array{icon: Icon, title: string, text: string|null}> $items
     */
    public function __construct(
        public SectionType $type,
        public SectionStyle $style,
        public ?string $heading,
        public ?string $body = null,
        public ?string $html = null,
        public ?string $linkLabel = null,
        public ?string $linkUrl = null,
        public array $cards = [],
        public array $tiles = [],
        public array $items = [],
    ) {}
}
