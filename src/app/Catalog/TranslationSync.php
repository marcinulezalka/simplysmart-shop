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

use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\DataModel;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\CatalogColumns;
use Simplysmart\Shop\Models\ProductTranslation;

/**
 * Zapis treści rekordu katalogu w językach sklepu do jego tabeli tłumaczeń (kategorie, produkty): wiersz na język
 * z nazwą, slug z podanego tekstu albo nazwy (Catalog\Slugs — unikalny w organizacji i języku), opis i SEO; języki
 * nieobecne w $contents są usuwane. Wywołujący otwiera transakcję.
 */
final class TranslationSync
{
    /**
     * @template TTranslation of DataModel
     *
     * @param class-string<TTranslation> $model tabela tłumaczeń
     * @param string $foreignKey kolumna właściciela w tabeli tłumaczeń
     * @param array<string, LocaleContent> $contents treść w językach (język → treść)
     */
    public static function sync(string $model, string $foreignKey, int $ownerId, int $organizationId, array $contents, bool $withShortDescription = false): void
    {
        foreach ($contents as $locale => $content) {
            $query = $model::query();
            $query->where($foreignKey, $ownerId)->where(CatalogColumns::LOCALE, $locale);
            $translation = $query->first() ?? new $model();
            $columns = [
                $foreignKey => $ownerId,
                Organization::FOREIGN_KEY => $organizationId,
                CatalogColumns::LOCALE => $locale,
                ColumnNames::NAME => $content->name,
                CatalogColumns::SLUG => Slugs::unique($model, $organizationId, $locale, $content->slug ?? $content->name, $translation->exists ? $translation->id : null),
                CatalogColumns::DESCRIPTION => $content->description,
                CatalogColumns::SEO_TITLE => $content->seoTitle,
                CatalogColumns::SEO_DESCRIPTION => $content->seoDescription,
            ];

            if ($withShortDescription) {
                $columns[ProductTranslation::SHORT_DESCRIPTION] = $content->shortDescription;
            }

            $translation->forceFill($columns)->save();
        }

        $stale = $model::query();
        $stale->where($foreignKey, $ownerId)->whereNotIn(CatalogColumns::LOCALE, array_keys($contents));
        $stale->forceDelete();
    }
}
