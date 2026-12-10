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

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\LazyCollection;
use Illuminate\Database\Eloquent\Collection;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Enums\ProductStatus;
use Simplysmart\Shop\Models\CatalogColumns;
use Simplysmart\Shop\Models\Category;
use Simplysmart\Shop\Models\Feature;
use Simplysmart\Shop\Models\FeatureValue;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Storefront\ProductFilter;
use Simplysmart\Shop\Storefront\ProductSort;

/**
 * Produkty widoczne na witrynie organizacji: opublikowane (Enums\ProductStatus::Published), włączone i z co najmniej
 * jednym włączonym wariantem. Strona listy z kategorią, frazą (nazwa w dowolnym języku sklepu albo SKU), filtrami
 * wartości cech i sortowaniem (cena — najtańszy włączony wariant), wartości cech filtrowalnych występujące w zawężeniu
 * (bez filtrów cech, żeby wybór się nie zamykał) i kartoteka po slugu z relacjami strony produktu.
 */
final readonly class StorefrontProducts
{
    /** Produkty pobierane naraz przez catalog(). */
    public const int CATALOG_CHUNK = 200;

    public function __construct(private ConnectionInterface $database) {}

    /**
     * @return LengthAwarePaginator<int, Product>
     */
    public function page(Organization $organization, ProductFilter $filter, int $perPage): LengthAwarePaginator
    {
        return $this->listing($organization, $filter)->paginate($perPage)->withQueryString();
    }

    /**
     * Pierwsze produkty zawężenia bez stronicowania (sekcje stron witryny).
     *
     * @return Collection<int, Product>
     */
    public function first(Organization $organization, ProductFilter $filter, int $limit): Collection
    {
        $query = $this->listing($organization, $filter);
        $query->limit($limit);

        return $query->get();
    }

    /**
     * Zapytanie listy: zawężenie, filtry cech, relacje karty i sortowanie.
     *
     * @return Builder<Product>
     */
    private function listing(Organization $organization, ProductFilter $filter): Builder
    {
        $query = $this->scoped($organization, $filter);

        foreach ($filter->valueIds as $valueIds) {
            $query->where(static function (Builder $query) use ($valueIds): void {
                $query->whereHas('featureValues', static fn(Builder $values) => $values->whereKey($valueIds))
                    ->orWhereHas('variants', static fn(Builder $variants) => $variants->where(ColumnNames::IS_ACTIVE, true)
                        ->whereHas('featureValues', static fn(Builder $values) => $values->whereKey($valueIds)));
            });
        }

        $query->with([
            'translations',
            'variants' => static fn($variants) => $variants->where(ColumnNames::IS_ACTIVE, true),
            'images' => static fn($images) => $images->orderBy(ColumnNames::SORT_ORDER),
        ]);
        $this->sort($query, $filter->sort);

        return $query;
    }

    /**
     * Cechy filtrowalne z wartościami, które mają produkty w zawężeniu (kategoria, fraza).
     *
     * @return Collection<int, Feature>
     */
    public function facets(Organization $organization, ProductFilter $filter): Collection
    {
        $productIds = $this->scoped($organization, $filter)->pluck(Product::TABLE . '.' . ColumnNames::ID)->all();
        $valueIds = $this->database->table(FeatureValue::PRODUCT_PIVOT)->whereIn(Product::FOREIGN_KEY, $productIds)->pluck(FeatureValue::FOREIGN_KEY)
            ->merge($this->database->table(FeatureValue::VARIANT_PIVOT)
                ->join(Variant::TABLE, Variant::TABLE . '.' . ColumnNames::ID, '=', FeatureValue::VARIANT_PIVOT . '.' . Variant::FOREIGN_KEY)
                ->whereIn(Variant::TABLE . '.' . Product::FOREIGN_KEY, $productIds)
                ->where(Variant::TABLE . '.' . ColumnNames::IS_ACTIVE, true)
                ->whereNull(Variant::TABLE . '.' . ColumnNames::DELETED_AT)
                ->pluck(FeatureValue::VARIANT_PIVOT . '.' . FeatureValue::FOREIGN_KEY))
            ->unique()->values()->all();

        $query = Feature::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(Feature::IS_FILTERABLE, true);
        $query->whereHas('values', static fn(Builder $values) => $values->whereKey($valueIds));
        $query->with(['values' => static fn($values) => $values->whereKey($valueIds)->orderBy(ColumnNames::SORT_ORDER)->orderBy(ColumnNames::NAME)]);
        $query->orderBy(ColumnNames::SORT_ORDER)->orderBy(ColumnNames::NAME);

        return $query->get();
    }

    /**
     * Widoczny produkt o slugu w języku witryny albo domyślnym, z treścią, kategorią główną, cechami, włączonymi
     * wariantami (z cechami) i galerią.
     */
    public function find(Organization $organization, string $slug, string $locale, string $defaultLocale): ?Product
    {
        $query = $this->visible($organization);
        $query->whereHas('translations', static fn(Builder $translations) => $translations->where(CatalogColumns::SLUG, $slug)->whereIn(CatalogColumns::LOCALE, [$locale, $defaultLocale]));
        $query->with([
            'translations',
            'category',
            'featureValues.feature',
            'variants' => static fn($variants) => $variants->where(ColumnNames::IS_ACTIVE, true)->with('featureValues.feature')->orderBy(CatalogColumns::PRICE)->orderBy(ColumnNames::ID),
            'images' => static fn($images) => $images->orderBy(ColumnNames::SORT_ORDER),
        ]);

        return $query->first();
    }

    /**
     * Wszystkie produkty widoczne na witrynie z tłumaczeniami, kategorią główną, włączonymi wariantami (z wartościami
     * cech) i zdjęciami — dla feedów produktowych (etap 10d), porcjami.
     *
     * @return LazyCollection<int, Product>
     */
    public function catalog(Organization $organization): LazyCollection
    {
        $query = $this->visible($organization);
        $query->with([
            'translations',
            'category',
            'variants' => static fn($variants) => $variants->where(ColumnNames::IS_ACTIVE, true)->with('featureValues')->orderBy(CatalogColumns::PRICE)->orderBy(ColumnNames::ID),
            'images' => static fn($images) => $images->orderBy(ColumnNames::SORT_ORDER),
        ]);

        return $query->lazyById(self::CATALOG_CHUNK, Product::TABLE . '.' . ColumnNames::ID, ColumnNames::ID);
    }

    /**
     * @return Builder<Product>
     */
    private function visible(Organization $organization): Builder
    {
        $query = Product::query();
        $query->where(Product::TABLE . '.' . Organization::FOREIGN_KEY, $organization->id)
            ->where(Product::TABLE . '.' . ColumnNames::STATUS, ProductStatus::Published->value)
            ->where(Product::TABLE . '.' . ColumnNames::IS_ACTIVE, true)
            ->whereHas('variants', static fn(Builder $variants) => $variants->where(ColumnNames::IS_ACTIVE, true));

        return $query;
    }

    /**
     * @return Builder<Product>
     */
    private function scoped(Organization $organization, ProductFilter $filter): Builder
    {
        $query = $this->visible($organization);

        if ($filter->categoryIds !== null) {
            $categoryIds = $filter->categoryIds;
            $query->whereHas('categories', static fn(Builder $categories) => $categories->whereIn(Category::TABLE . '.' . ColumnNames::ID, $categoryIds));
        }

        if ($filter->search !== null) {
            $like = '%' . addcslashes($filter->search, '%_\\') . '%';
            $query->where(static function (Builder $query) use ($like): void {
                $query->whereHas('translations', static fn(Builder $translations) => $translations->where(ColumnNames::NAME, 'like', $like))
                    ->orWhereHas('variants', static fn(Builder $variants) => $variants->where(ColumnNames::IS_ACTIVE, true)->where(Variant::SKU, 'like', $like));
            });
        }

        return $query;
    }

    /**
     * @param Builder<Product> $query
     */
    private function sort(Builder $query, ProductSort $sort): void
    {
        $lowestPrice = Variant::query()->selectRaw('min(' . CatalogColumns::PRICE . ')')
            ->whereColumn(Variant::TABLE . '.' . Product::FOREIGN_KEY, Product::TABLE . '.' . ColumnNames::ID)
            ->where(ColumnNames::IS_ACTIVE, true);

        match ($sort) {
            ProductSort::Recommended => $query->orderBy(Product::TABLE . '.' . ColumnNames::NAME),
            ProductSort::PriceAscending => $query->orderBy($lowestPrice),
            ProductSort::PriceDescending => $query->orderByDesc($lowestPrice),
            ProductSort::Newest => $query->orderByDesc(Product::TABLE . '.' . ColumnNames::CREATED_AT),
        };
        $query->orderBy(Product::TABLE . '.' . ColumnNames::ID);
    }
}
