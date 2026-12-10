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

namespace Simplysmart\Shop\Models;

/**
 * Nazwy i długości kolumn wspólnych dla tabel katalogu: treść w języku (tłumaczenia kategorii i produktów), kody cech
 * i kwoty w groszach.
 */
final class CatalogColumns
{
    /** Kod języka treści (`pl`, `en`) z `shop.catalog.locales`. */
    public const string LOCALE = 'locale';

    public const int LOCALE_MAX_LENGTH = 8;

    /** Segment adresu na witrynie, unikalny w organizacji i języku. */
    public const string SLUG = 'slug';

    public const int SLUG_MAX_LENGTH = 160;

    public const string DESCRIPTION = 'description';

    public const string SEO_TITLE = 'seo_title';

    public const int SEO_TITLE_MAX_LENGTH = 160;

    public const string SEO_DESCRIPTION = 'seo_description';

    public const int SEO_DESCRIPTION_MAX_LENGTH = 320;

    /** Kod techniczny cechy albo wartości (`rozmiar`, `xl`), unikalny w rodzicu. */
    public const string CODE = 'code';

    public const int CODE_MAX_LENGTH = 60;

    /** Kwota brutto w groszach. */
    public const string PRICE = 'price';
}
