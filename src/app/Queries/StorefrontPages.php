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

namespace Simplysmart\Shop\Queries;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Database\Eloquent\Builder;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Http\Controllers\Storefront\PageController;
use Simplysmart\Shop\Models\CatalogColumns;
use Simplysmart\Shop\Models\Page;
use Simplysmart\Shop\Models\PageTranslation;
use Simplysmart\Shop\Storefront\Translations;

/**
 * Strony witryny organizacji: tylko opublikowane, z treścią w języku witryny albo domyślnym. Strona główna
 * (`is_default`), strona po slugu (w języku witryny albo domyślnym) i adres strony — główna zawsze na `/`.
 * Strony mają załadowane tłumaczenia i sekcje w kolejności.
 */
final readonly class StorefrontPages
{
    public function __construct(private UrlGenerator $urls) {}

    public function home(Organization $organization, string $locale, string $defaultLocale): ?Page
    {
        $query = $this->published($organization, $locale, $defaultLocale);
        $query->where(ColumnNames::IS_DEFAULT, true);

        return $query->first();
    }

    public function find(Organization $organization, string $slug, string $locale, string $defaultLocale): ?Page
    {
        $query = $this->published($organization, $locale, $defaultLocale);
        $query->whereHas('translations', static fn(Builder $translations) => $translations->where(CatalogColumns::SLUG, $slug)->whereIn(CatalogColumns::LOCALE, [$locale, $defaultLocale]));

        return $query->first();
    }

    public function url(Page $page, string $locale, string $defaultLocale): ?string
    {
        if ($page->is_default) {
            return $this->urls->route(PageController::HOME);
        }

        $translation = Translations::pick($page->translations, $locale, $defaultLocale);

        return $translation instanceof PageTranslation ? $this->urls->route(PageController::PAGE, ['slug' => $translation->slug]) : null;
    }

    /**
     * @return Builder<Page>
     */
    private function published(Organization $organization, string $locale, string $defaultLocale): Builder
    {
        $query = Page::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(ColumnNames::IS_ACTIVE, true);
        $query->whereHas('translations', static fn(Builder $translations) => $translations->whereIn(CatalogColumns::LOCALE, [$locale, $defaultLocale]));
        $query->with(['translations', 'sections' => static fn($sections) => $sections->orderBy(ColumnNames::SORT_ORDER)->orderBy(ColumnNames::ID)]);

        return $query;
    }
}
