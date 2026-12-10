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

use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\CatalogColumns;
use Simplysmart\Shop\Models\Category;
use Simplysmart\Shop\Models\CategoryTranslation;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Queries\CategoryTree;

/**
 * Zapis kategorii organizacji z treścią w językach sklepu (tłumaczenie bez nazwy znika, slug z nazwy, unikalny
 * w organizacji i języku). Kategoria nie może trafić pod siebie ani pod swoją podkategorię; usunąć można tylko kategorię
 * bez podkategorii — produkty tracą ją jako główną i dodatkową. Jedna transakcja na zmianę.
 */
final readonly class CategoryManagement
{
    public function __construct(
        private ConnectionInterface $database,
        private CategoryTree $tree,
    ) {}

    public function create(Organization $organization, CategoryData $data): Category
    {
        return $this->database->transaction(function () use ($organization, $data): Category {
            $category = (new Category())->forceFill([Organization::FOREIGN_KEY => $organization->id]);
            $this->fill($category, $data);

            return $category;
        });
    }

    /**
     * @throws ValidationException gdy nowa kategoria nadrzędna leży w gałęzi tej kategorii
     */
    public function update(Category $category, CategoryData $data): void
    {
        if ($data->parentId !== null && in_array($data->parentId, [$category->id, ...$this->tree->descendantIds($category)], true)) {
            throw ValidationException::withMessages(['parent' => text('shop::admin.categories.parent_cycle')]);
        }

        $this->database->transaction(fn() => $this->fill($category, $data));
    }

    /**
     * @throws ValidationException gdy kategoria ma podkategorie
     */
    public function delete(Category $category): void
    {
        if ($this->tree->descendantIds($category) !== []) {
            throw ValidationException::withMessages(['category' => text('shop::admin.categories.has_children')]);
        }

        $this->database->transaction(static function () use ($category): void {
            Product::query()->where(Category::FOREIGN_KEY, $category->id)->update([Category::FOREIGN_KEY => null]);
            $category->products()->detach();
            $category->delete();
        });
    }

    private function fill(Category $category, CategoryData $data): void
    {
        $category->forceFill([
            ColumnNames::NAME => $data->name,
            ColumnNames::PARENT_ID => $data->parentId,
            ColumnNames::IS_ACTIVE => $data->active,
            ColumnNames::SORT_ORDER => $data->sortOrder,
        ])->save();

        foreach ($data->contents as $locale => $content) {
            $translation = $category->translations()->where(CatalogColumns::LOCALE, $locale)->first() ?? new CategoryTranslation();
            $translation->forceFill([
                Category::FOREIGN_KEY => $category->id,
                Organization::FOREIGN_KEY => $category->organization_id,
                CatalogColumns::LOCALE => $locale,
                ColumnNames::NAME => $content->name,
                CatalogColumns::SLUG => Slugs::unique(CategoryTranslation::class, $category->organization_id, $locale, $content->slug ?? $content->name, $translation->exists ? $translation->id : null),
                CatalogColumns::DESCRIPTION => $content->description,
                CatalogColumns::SEO_TITLE => $content->seoTitle,
                CatalogColumns::SEO_DESCRIPTION => $content->seoDescription,
            ])->save();
        }

        $stale = $category->translations();
        $stale->whereNotIn(CatalogColumns::LOCALE, array_keys($data->contents));
        $stale->forceDelete();
    }
}
