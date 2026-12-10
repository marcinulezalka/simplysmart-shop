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

use Simplysmart\Shop\Catalog\LocaleContent;

/**
 * Strona witryny z formularza panelu: nazwa robocza, publikacja, strona główna, kolejność i treść w językach sklepu
 * (nazwa — tytuł, slug, opis — wstęp, SEO).
 */
final readonly class PageData
{
    /**
     * @param array<string, LocaleContent> $contents język → treść (języki bez tytułu pominięte)
     */
    public function __construct(
        public string $name,
        public bool $active,
        public bool $home,
        public int $sortOrder,
        public array $contents,
    ) {}
}
