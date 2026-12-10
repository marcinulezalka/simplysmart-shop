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

use Illuminate\Support\Collection;
use Simplysmart\Polygon\Models\DataModel;
use Simplysmart\Shop\Models\CatalogColumns;

/**
 * Wybór tłumaczenia rekordu katalogu na witrynie: w języku witryny, a bez niego w języku domyślnym sklepu (rekord bez
 * obu nie jest pokazywany).
 */
final class Translations
{
    /**
     * @template TTranslation of DataModel
     *
     * @param Collection<int, TTranslation> $translations
     * @return TTranslation|null
     */
    public static function pick(Collection $translations, string $locale, string $defaultLocale): ?DataModel
    {
        return $translations->firstWhere(CatalogColumns::LOCALE, $locale) ?? $translations->firstWhere(CatalogColumns::LOCALE, $defaultLocale);
    }
}
