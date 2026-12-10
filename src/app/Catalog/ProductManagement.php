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
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\Category;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Models\ProductTranslation;

/**
 * Zapis kartoteki produktu organizacji: kolumny, kategorie (główna zawsze też w tabeli łączącej, żeby lista kategorii
 * witryny widziała produkt), wartości cech całego produktu i treść w językach sklepu (Catalog\TranslationSync). Nowy
 * produkt dostaje od razu pierwszy wariant (Catalog\VariantManagement). Jedna transakcja na zmianę; usunięcie jest
 * miękkie (warianty, ceny i zdjęcia zostają do przywrócenia).
 */
final readonly class ProductManagement
{
    public function __construct(
        private ConnectionInterface $database,
        private VariantManagement $variants,
    ) {}

    public function create(Organization $organization, ProductData $data, VariantData $variant): Product
    {
        return $this->database->transaction(function () use ($organization, $data, $variant): Product {
            $product = (new Product())->forceFill([Organization::FOREIGN_KEY => $organization->id]);
            $this->fill($product, $data);
            $this->variants->create($product, $variant);

            return $product;
        });
    }

    public function update(Product $product, ProductData $data): void
    {
        $this->database->transaction(fn() => $this->fill($product, $data));
    }

    public function delete(Product $product): void
    {
        $this->database->transaction(static fn() => $product->delete());
    }

    private function fill(Product $product, ProductData $data): void
    {
        $product->forceFill([
            ColumnNames::NAME => $data->name,
            Product::TAX_RATE_ID => $data->taxRateId,
            Category::FOREIGN_KEY => $data->categoryId,
            ColumnNames::STATUS => $data->status,
            ColumnNames::IS_ACTIVE => $data->active,
        ])->save();

        $product->categories()->sync(array_values(array_unique($data->categoryId === null ? $data->categoryIds : [$data->categoryId, ...$data->categoryIds])));
        $product->featureValues()->sync($data->featureValueIds);
        TranslationSync::sync(ProductTranslation::class, Product::FOREIGN_KEY, $product->id, $product->organization_id, $data->contents, withShortDescription: true);
    }
}
