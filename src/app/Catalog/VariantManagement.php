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
use Simplysmart\Shop\Models\FeatureValue;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Models\ProductImage;
use Simplysmart\Shop\Models\Variant;

/**
 * Zapis wariantów produktu: SKU, EAN, waga, widoczność i wartości cech rozróżniających; cenę zapisuje wyłącznie
 * Catalog\VariantPricing (okres ceny dla Omnibusa). Nazwa robocza wariantu powstaje z wartości cech („M / czarny”),
 * a bez nich z SKU. Ostatniego wariantu produktu nie da się usunąć; zdjęcia usuniętego wariantu wracają do całego
 * produktu. Jedna transakcja na zmianę.
 */
final readonly class VariantManagement
{
    /** Separator wartości cech w nazwie roboczej wariantu. */
    public const string NAME_SEPARATOR = ' / ';

    public function __construct(
        private ConnectionInterface $database,
        private VariantPricing $pricing,
    ) {}

    public function create(Product $product, VariantData $data): Variant
    {
        return $this->database->transaction(function () use ($product, $data): Variant {
            $variant = (new Variant())->forceFill([Product::FOREIGN_KEY => $product->id, Organization::FOREIGN_KEY => $product->organization_id]);
            $this->fill($variant, $data);

            return $variant;
        });
    }

    public function update(Variant $variant, VariantData $data): void
    {
        $this->database->transaction(fn() => $this->fill($variant, $data));
    }

    /**
     * @throws ValidationException gdy to ostatni wariant produktu
     */
    public function delete(Variant $variant): void
    {
        if (Variant::query()->where(Product::FOREIGN_KEY, $variant->product_id)->count() <= 1) {
            throw ValidationException::withMessages(['variant' => text('shop::admin.products.last_variant')]);
        }

        $this->database->transaction(static function () use ($variant): void {
            ProductImage::query()->where(Variant::FOREIGN_KEY, $variant->id)->update([Variant::FOREIGN_KEY => null]);
            $variant->featureValues()->detach();
            $variant->delete();
        });
    }

    private function fill(Variant $variant, VariantData $data): void
    {
        $variant->forceFill([
            ColumnNames::NAME => $this->workingName($data),
            Variant::SKU => $data->sku,
            Variant::EAN => $data->ean,
            Variant::WEIGHT => $data->weight,
            ColumnNames::IS_ACTIVE => $data->active,
            Variant::ALLOW_BACKORDER => $data->allowBackorder,
            Variant::SAFETY_STOCK => $data->safetyStock,
        ])->save();

        $variant->featureValues()->sync($data->axisValueIds);
        $this->pricing->set($variant, $data->price, $data->compareAtPrice);
    }

    private function workingName(VariantData $data): string
    {
        if ($data->axisValueIds === []) {
            return $data->sku;
        }

        $query = FeatureValue::query();
        $query->whereKey($data->axisValueIds)->orderBy(ColumnNames::SORT_ORDER)->orderBy(ColumnNames::NAME);

        return $query->pluck(ColumnNames::NAME)->implode(self::NAME_SEPARATOR);
    }
}
