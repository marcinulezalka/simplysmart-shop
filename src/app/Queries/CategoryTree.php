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

use Illuminate\Database\Eloquent\Collection;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\Category;

/**
 * Kategorie organizacji jako drzewo spłaszczone w kolejności wyświetlania (rodzic, potem jego dzieci według
 * `sort_order` i nazwy), gałęzie kategorii i wyszukanie po tokenie w organizacji.
 */
final readonly class CategoryTree
{
    /**
     * @return list<CategoryRow>
     */
    public function rows(Organization $organization): array
    {
        $byParent = $this->all($organization)->groupBy(static fn(Category $category): int => $category->parent_id ?? 0);
        $rows = [];
        $walk = static function (int $parentId, int $depth) use (&$walk, &$rows, $byParent): void {
            foreach ($byParent->get($parentId, []) as $category) {
                $rows[] = new CategoryRow($category, $depth);
                $walk($category->id, $depth + 1);
            }
        };
        $walk(0, 0);

        return $rows;
    }

    /**
     * Id wszystkich podkategorii (dzieci, wnuki…) kategorii.
     *
     * @return list<int>
     */
    public function descendantIds(Category $category): array
    {
        $ids = [];
        $parents = [$category->id];

        while ($parents !== []) {
            $query = Category::query();
            $query->whereIn(ColumnNames::PARENT_ID, $parents);
            $parents = array_values(array_filter($query->pluck('id')->all(), is_int(...)));
            $ids = [...$ids, ...$parents];
        }

        return $ids;
    }

    public function find(Organization $organization, string $token): ?Category
    {
        $query = Category::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(ColumnNames::TOKEN, $token);

        return $query->first();
    }

    /**
     * Identyfikatory kategorii organizacji o podanych tokenach (obce i nieznane pomija).
     *
     * @param list<string> $tokens
     * @return list<int>
     */
    public function ids(Organization $organization, array $tokens): array
    {
        if ($tokens === []) {
            return [];
        }

        $query = Category::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->whereIn(ColumnNames::TOKEN, $tokens);

        return array_values($query->get()->map(static fn(Category $category): int => $category->id)->all());
    }

    /**
     * @return Collection<int, Category>
     */
    private function all(Organization $organization): Collection
    {
        $query = Category::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->with('translations');
        $query->orderBy(ColumnNames::SORT_ORDER)->orderBy(ColumnNames::NAME);

        return $query->get();
    }
}
