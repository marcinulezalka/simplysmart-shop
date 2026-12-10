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

use Illuminate\Config\Repository;

/**
 * Ustawienia katalogu z configu `shop.catalog` z typami: języki treści i obróbka zdjęć produktów.
 */
final readonly class CatalogSettings
{
    /** Język, gdy `shop.catalog.locales` jest pusty. */
    public const string FALLBACK_LOCALE = 'pl';

    public function __construct(private Repository $config) {}

    /**
     * Języki treści katalogu; pierwszy jest domyślny.
     *
     * @return non-empty-list<string>
     */
    public function locales(): array
    {
        $locales = array_values(array_filter($this->config->array('shop.catalog.locales', []), is_string(...)));

        return $locales === [] ? [self::FALLBACK_LOCALE] : $locales;
    }

    public function defaultLocale(): string
    {
        return $this->locales()[0];
    }

    public function imageDisk(): string
    {
        return $this->config->string('shop.catalog.images.disk', 'public');
    }

    public function imageDirectory(): string
    {
        return $this->config->string('shop.catalog.images.directory', 'shop/products');
    }

    /**
     * Szerokości plików WebP zdjęcia, rosnąco.
     *
     * @return non-empty-list<int>
     */
    public function imageWidths(): array
    {
        $widths = array_values(array_filter($this->config->array('shop.catalog.images.widths', []), is_int(...)));
        sort($widths);

        return $widths === [] ? [800] : $widths;
    }

    public function imageQuality(): int
    {
        return $this->config->integer('shop.catalog.images.quality', 82);
    }

    public function imageMaxKilobytes(): int
    {
        return $this->config->integer('shop.catalog.images.max_kilobytes', 10240);
    }

    public function imageMinDimension(): int
    {
        return $this->config->integer('shop.catalog.images.min_dimension', 200);
    }

    public function imageMaxDimension(): int
    {
        return $this->config->integer('shop.catalog.images.max_dimension', 5000);
    }
}
