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

use Illuminate\Validation\Validator;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Shop\Catalog\VariantData;

/**
 * Wariant produktu (dodanie i zmiana): SKU unikalne w organizacji, EAN, cena brutto i cena przed obniżką (wyższa od
 * ceny), waga, widoczność i wartości cech rozróżniających (tokeny — rozwiązuje kontroler w organizacji).
 */
final class VariantRequest extends AdminFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $variant = $this->route('variant');

        return [
            ...$this->variantRules(is_string($variant) ? $variant : null),
            ColumnNames::IS_ACTIVE => ['boolean'],
        ];
    }

    /**
     * @return list<\Closure(Validator): void>
     */
    public function after(): array
    {
        return [$this->checkCompareAtPrice(...)];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->variantAttributes();
    }

    /**
     * @param list<int> $axisValueIds
     */
    public function toVariantData(array $axisValueIds): VariantData
    {
        return $this->variantData($this->boolean(ColumnNames::IS_ACTIVE), $axisValueIds);
    }
}
