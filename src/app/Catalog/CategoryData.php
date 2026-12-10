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
 * Kategoria z formularza panelu: nazwa robocza, kategoria nadrzędna (id w tej samej organizacji albo null), widoczność,
 * kolejność i treść w językach sklepu.
 */
final readonly class CategoryData
{
    /**
     * @param array<string, LocaleContent> $contents język → treść (języki bez nazwy pominięte)
     */
    public function __construct(
        public string $name,
        public ?int $parentId,
        public bool $active,
        public int $sortOrder,
        public array $contents,
    ) {}
}
