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
use Illuminate\Database\Eloquent\Collection;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Http\Controllers\Storefront\CatalogController;
use Simplysmart\Shop\Models\CatalogColumns;
use Simplysmart\Shop\Models\Category;
use Simplysmart\Shop\Models\CategoryTranslation;
use Simplysmart\Shop\Storefront\MenuItem;
use Simplysmart\Shop\Storefront\Translations;

/**
 * Kategorie witryny organizacji: tylko włączone, z treścią w języku witryny albo domyślnym, a ukryta kategoria ukrywa
 * całą gałąź. Menu nagłówka (trzy poziomy: pasek, kolumny mega menu, odnośniki), kategoria po slugu z gałęzią
 * do zawężenia listy i okruszki od korzenia.
 */
final readonly class StorefrontCategories
{
    /** Poziomy menu: pasek kategorii, kolumny mega menu, odnośniki w kolumnach. */
    public const int MENU_DEPTH = 3;

    public function __construct(private UrlGenerator $urls) {}

    /**
     * @return list<MenuItem>
     */
    public function menu(Organization $organization, string $locale, string $defaultLocale): array
    {
        return $this->items($this->visible($organization, $locale, $defaultLocale), 0, $locale, $defaultLocale, 1);
    }

    /**
     * Widoczne podkategorie kategorii $parentId (null — kategorie główne), jeden poziom (kafle sekcji stron).
     *
     * @return list<MenuItem>
     */
    public function children(Organization $organization, ?int $parentId, string $locale, string $defaultLocale): array
    {
        return $this->items($this->visible($organization, $locale, $defaultLocale), $parentId ?? 0, $locale, $defaultLocale, self::MENU_DEPTH);
    }

    /**
     * Widoczna kategoria po id (null — ukryta, bez treści albo z innej organizacji).
     */
    public function visibleById(Organization $organization, int $id, string $locale, string $defaultLocale): ?Category
    {
        return $this->visible($organization, $locale, $defaultLocale)->firstWhere(ColumnNames::ID, $id);
    }

    public function find(Organization $organization, string $slug, string $locale, string $defaultLocale): ?Category
    {
        return $this->visible($organization, $locale, $defaultLocale)->first(
            static fn(Category $category): bool => $category->translations->contains(
                static fn(CategoryTranslation $translation): bool => $translation->slug === $slug && in_array($translation->locale, [$locale, $defaultLocale], true),
            ),
        );
    }

    /**
     * Kategoria i jej widoczne podkategorie (wszystkie poziomy).
     *
     * @return list<int>
     */
    public function branchIds(Organization $organization, Category $category, string $locale, string $defaultLocale): array
    {
        $visible = $this->visible($organization, $locale, $defaultLocale);
        $ids = [$category->id];

        for ($index = 0; $index < count($ids); $index++) {
            $parentId = $ids[$index];
            foreach ($visible->where(ColumnNames::PARENT_ID, $parentId) as $child) {
                $ids[] = $child->id;
            }
        }

        return $ids;
    }

    /**
     * Okruszki: kategorie od korzenia do $category włącznie.
     *
     * @return list<Category>
     */
    public function trail(Organization $organization, Category $category, string $locale, string $defaultLocale): array
    {
        $visible = $this->visible($organization, $locale, $defaultLocale)->keyBy(ColumnNames::ID);
        $trail = [];

        for ($current = $category; $current !== null; $current = $current->parent_id === null ? null : $visible->get($current->parent_id)) {
            array_unshift($trail, $current);
        }

        return $trail;
    }

    public function url(Category $category, string $locale, string $defaultLocale): string
    {
        return $this->urls->route(CatalogController::CATEGORY, ['slug' => Translations::pick($category->translations, $locale, $defaultLocale)?->getAttribute(CatalogColumns::SLUG)]);
    }

    public function name(Category $category, string $locale, string $defaultLocale): string
    {
        $name = Translations::pick($category->translations, $locale, $defaultLocale)?->getAttribute(ColumnNames::NAME);

        return is_string($name) ? $name : $category->name;
    }

    /**
     * Włączone kategorie z treścią, których wszyscy przodkowie też są widoczni, w kolejności drzewa.
     *
     * @return Collection<int, Category>
     */
    private function visible(Organization $organization, string $locale, string $defaultLocale): Collection
    {
        $query = Category::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(ColumnNames::IS_ACTIVE, true)->with('translations');
        $query->orderBy(ColumnNames::SORT_ORDER)->orderBy(ColumnNames::NAME);
        $all = $query->get()->filter(static fn(Category $category): bool => Translations::pick($category->translations, $locale, $defaultLocale) !== null);
        $byId = $all->keyBy(ColumnNames::ID);

        return $all->filter(static function (Category $category) use ($byId): bool {
            for ($current = $category; $current !== null && $current->parent_id !== null; $current = $byId->get($current->parent_id)) {
                if (! $byId->has($current->parent_id)) {
                    return false;
                }
            }

            return true;
        })->values();
    }

    /**
     * @param Collection<int, Category> $categories
     * @return list<MenuItem>
     */
    private function items(Collection $categories, int $parentId, string $locale, string $defaultLocale, int $depth): array
    {
        $items = [];

        foreach ($categories as $category) {
            if (($category->parent_id ?? 0) === $parentId) {
                $items[] = new MenuItem(
                    $this->name($category, $locale, $defaultLocale),
                    $this->url($category, $locale, $defaultLocale),
                    $depth < self::MENU_DEPTH ? $this->items($categories, $category->id, $locale, $defaultLocale, $depth + 1) : [],
                );
            }
        }

        return $items;
    }
}
