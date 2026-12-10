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

namespace Simplysmart\Shop\Http\Requests\Admin;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Shop\Catalog\ProductData;
use Simplysmart\Shop\Catalog\TaxRateOptions;
use Simplysmart\Shop\Catalog\VariantData;
use Simplysmart\Shop\Enums\ProductStatus;
use Simplysmart\Shop\Models\Category;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Queries\ProductList;

/**
 * Kartoteka produktu: nazwa robocza, stawka VAT (obowiązująca albo dotychczasowa — Catalog\TaxRateOptions), kategoria
 * główna i dodatkowe, wartości cech całego produktu (tokeny — rozwiązuje kontroler w organizacji), stan, widoczność
 * i treść w językach. Nowy produkt (trasa bez {product}) podaje też pierwszy wariant: SKU i cenę.
 */
final class ProductRequest extends AdminFormRequest
{
    public const string TAX_RATE = 'tax_rate';

    public const string CATEGORY = 'category';

    public const string CATEGORIES = 'categories';

    public const string FEATURES = 'features';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ColumnNames::NAME => ['required', 'string', 'max:255'],
            self::TAX_RATE => ['required', 'integer', Rule::in($this->container->make(TaxRateOptions::class)->ids($this->product()?->tax_rate_id))],
            self::CATEGORY => ['nullable', 'string', 'max:64'],
            self::CATEGORIES => ['nullable', 'array'],
            self::CATEGORIES . '.*' => ['string', 'max:64'],
            self::FEATURES => ['nullable', 'array'],
            self::FEATURES . '.*' => ['string', 'max:64'],
            ColumnNames::STATUS => [$this->creating() ? 'nullable' : 'required', Rule::enum(ProductStatus::class)],
            ColumnNames::IS_ACTIVE => ['boolean'],
            ...$this->contentRules(withShortDescription: true),
            ...($this->creating() ? $this->variantRules() : []),
        ];
    }

    /**
     * @return list<\Closure(Validator): void>
     */
    public function after(): array
    {
        return $this->creating() ? [$this->checkCompareAtPrice(...)] : [];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ColumnNames::NAME => text_data('shop::' . Product::class, ColumnNames::NAME),
            self::TAX_RATE => text_data('shop::' . Product::class, Product::TAX_RATE_ID),
            self::CATEGORY => text_data('shop::' . Product::class, Category::FOREIGN_KEY),
            ColumnNames::STATUS => text_data('shop::' . Product::class, ColumnNames::STATUS),
            ...$this->contentAttributes(),
            ...$this->variantAttributes(),
        ];
    }

    public function categoryToken(): ?string
    {
        return RequestInput::text($this, self::CATEGORY);
    }

    /**
     * @param list<int> $categoryIds
     * @param list<int> $featureValueIds
     */
    public function toProductData(?int $categoryId, array $categoryIds, array $featureValueIds): ProductData
    {
        return new ProductData(
            RequestInput::required($this, ColumnNames::NAME),
            $this->integer(self::TAX_RATE),
            $categoryId,
            $categoryIds,
            $featureValueIds,
            $this->enum(ColumnNames::STATUS, ProductStatus::class) ?? ProductStatus::Draft,
            $this->creating() || $this->boolean(ColumnNames::IS_ACTIVE),
            $this->contents(),
        );
    }

    /**
     * Pierwszy wariant nowego produktu (widoczny, bez cech).
     */
    public function toVariantData(): VariantData
    {
        return $this->variantData(true);
    }

    private function creating(): bool
    {
        return ! is_string($this->route('product'));
    }

    private function product(): ?Product
    {
        $token = $this->route('product');

        return is_string($token) ? $this->container->make(ProductList::class)->find($this->organization(), $token) : null;
    }
}
