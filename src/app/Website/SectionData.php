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

namespace Simplysmart\Shop\Website;

use Simplysmart\Shop\Enums\SectionStyle;
use Simplysmart\Shop\Enums\SectionType;
use Simplysmart\Shop\Storefront\ProductSort;

/**
 * Sekcja strony z formularza panelu: rodzaj, widoczność, wygląd, źródło produktów i kafli (kategoria tej samej
 * organizacji albo null, liczba pozycji, sortowanie), odnośnik przycisku, teksty w językach
 * (`język → [heading, body, link_label]`, puste pominięte) i wyróżniki paska.
 */
final readonly class SectionData
{
    /**
     * @param array<string, array<string, string>> $content
     * @param list<SectionItem> $items
     */
    public function __construct(
        public SectionType $type,
        public bool $active,
        public SectionStyle $style,
        public ?int $categoryId,
        public int $itemLimit,
        public ?ProductSort $productSort,
        public ?string $linkUrl,
        public array $content,
        public array $items = [],
    ) {}
}
