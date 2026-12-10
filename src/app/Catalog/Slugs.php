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

use Illuminate\Support\Str;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\CatalogColumns;

/**
 * Slugi treści katalogu: z podanego tekstu albo nazwy, małe litery ASCII z myślnikami, unikalne w organizacji i języku
 * tabeli tłumaczeń (zajęty dostaje `-2`, `-3`…; własny wiersz $ignoreId się nie liczy, usunięte miękko — tak, bo trzyma je
 * unikalny indeks).
 */
final class Slugs
{
    /** Slug, gdy tekst nie ma ani jednej litery ani cyfry. */
    public const string FALLBACK = 'pozycja';

    public static function make(string $text): string
    {
        $slug = Str::slug($text, language: 'pl');

        return Str::limit($slug === '' ? self::FALLBACK : $slug, CatalogColumns::SLUG_MAX_LENGTH - 6, '');
    }

    /**
     * @param class-string<\Illuminate\Database\Eloquent\Model> $model tabela tłumaczeń
     */
    public static function unique(string $model, int $organizationId, string $locale, string $text, ?int $ignoreId = null): string
    {
        $base = self::make($text);
        $slug = $base;

        for ($suffix = 2; self::taken($model, $organizationId, $locale, $slug, $ignoreId); $suffix++) {
            $slug = "{$base}-{$suffix}";
        }

        return $slug;
    }

    /**
     * @param class-string<\Illuminate\Database\Eloquent\Model> $model
     */
    private static function taken(string $model, int $organizationId, string $locale, string $slug, ?int $ignoreId): bool
    {
        $query = $model::query()->withoutGlobalScopes();
        $query->where(Organization::FOREIGN_KEY, $organizationId)->where(CatalogColumns::LOCALE, $locale)->where(CatalogColumns::SLUG, $slug);

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        return $query->exists();
    }
}
