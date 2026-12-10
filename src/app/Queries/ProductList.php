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
use Illuminate\Database\Eloquent\Builder;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Models\ProductImage;
use Simplysmart\Shop\Models\Variant;

/**
 * Produkty organizacji dla panelu: strona listy (szukanie po nazwie roboczej, nazwie w językach i SKU), kartoteka
 * z relacjami ekranu edycji oraz wariant i zdjęcie po tokenie — zawsze w granicach organizacji (obcy token to brak).
 */
final readonly class ProductList
{
    public const int PER_PAGE = 50;

    /**
     * @return LengthAwarePaginator<int, Product>
     */
    public function page(Organization $organization, ?string $search = null): LengthAwarePaginator
    {
        $query = Product::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->with(['translations', 'variants', 'category']);

        if ($search !== null) {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(static function (Builder $query) use ($like): void {
                $query->where(ColumnNames::NAME, 'like', $like)
                    ->orWhereHas('translations', static fn(Builder $translations) => $translations->where(ColumnNames::NAME, 'like', $like))
                    ->orWhereHas('variants', static fn(Builder $variants) => $variants->where(Variant::SKU, 'like', $like));
            });
        }

        $query->orderBy(ColumnNames::NAME);

        return $query->paginate(self::PER_PAGE)->withQueryString();
    }

    /**
     * Kartoteka z treścią, kategoriami, cechami, wariantami (z cechami) i zdjęciami w kolejności galerii.
     */
    public function find(Organization $organization, string $token): ?Product
    {
        $query = Product::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(ColumnNames::TOKEN, $token);
        $query->with([
            'translations',
            'categories',
            'featureValues',
            'variants' => static fn($variants) => $variants->with('featureValues')->orderBy(ColumnNames::ID),
            'images' => static fn($images) => $images->orderBy(ColumnNames::SORT_ORDER),
        ]);

        return $query->first();
    }

    public function findVariant(Organization $organization, string $token): ?Variant
    {
        $query = Variant::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(ColumnNames::TOKEN, $token);

        return $query->first();
    }

    public function findImage(Organization $organization, string $token): ?ProductImage
    {
        $query = ProductImage::query();
        $query->where(ColumnNames::TOKEN, $token);
        $query->whereHas('product', static fn(Builder $product) => $product->where(Organization::FOREIGN_KEY, $organization->id));

        return $query->first();
    }

    /**
     * Czy SKU jest wolne w organizacji (usunięte warianty też je trzymają — unikalny indeks).
     */
    public function skuTaken(Organization $organization, string $sku, ?string $ignoreToken = null): bool
    {
        $query = Variant::query()->withoutGlobalScopes();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(Variant::SKU, $sku);

        if ($ignoreToken !== null) {
            $query->where(ColumnNames::TOKEN, '!=', $ignoreToken);
        }

        return $query->exists();
    }
}
