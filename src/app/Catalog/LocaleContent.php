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

namespace Simplysmart\Shop\Catalog;

/**
 * Treść rekordu katalogu w jednym języku z formularza panelu: nazwa na witrynie, slug (pusty — z nazwy), opis, SEO
 * i krótki opis (tylko produkt).
 */
final readonly class LocaleContent
{
    public function __construct(
        public string $name,
        public ?string $slug = null,
        public ?string $description = null,
        public ?string $seoTitle = null,
        public ?string $seoDescription = null,
        public ?string $shortDescription = null,
    ) {}
}
