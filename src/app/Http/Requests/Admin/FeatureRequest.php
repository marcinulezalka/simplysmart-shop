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
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Catalog\FeatureData;
use Simplysmart\Shop\Catalog\Slugs;
use Simplysmart\Shop\Models\CatalogColumns;
use Simplysmart\Shop\Models\Feature;
use Simplysmart\Shop\Support\AdminContext;

/**
 * Cecha (ekran „Cechy”): kod unikalny w organizacji (pusty — z nazwy), nazwy w językach sklepu, kolejność, filtr
 * na witrynie i oś wariantów.
 */
final class FeatureRequest extends AdminFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $feature = $this->route('feature');
        $unique = Rule::unique(Feature::TABLE, CatalogColumns::CODE)->where(Organization::FOREIGN_KEY, $this->container->make(AdminContext::class)->organization()->id);

        return [
            CatalogColumns::CODE => ['nullable', 'string', 'max:' . CatalogColumns::CODE_MAX_LENGTH, 'regex:' . self::CODE_PATTERN, is_string($feature) ? $unique->ignore($feature, ColumnNames::TOKEN) : $unique],
            ColumnNames::SORT_ORDER => ['nullable', 'integer', 'min:0', 'max:9999'],
            Feature::IS_FILTERABLE => ['boolean'],
            Feature::IS_VARIANT_AXIS => ['boolean'],
            ...$this->nameRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [CatalogColumns::CODE => text_data('shop::' . Feature::class, CatalogColumns::CODE), ...$this->contentAttributes()];
    }

    public function toFeatureData(): FeatureData
    {
        $names = $this->names();

        return new FeatureData(
            RequestInput::text($this, CatalogColumns::CODE) ?? Slugs::make($names[array_key_first($names)]),
            $names,
            $this->integer(ColumnNames::SORT_ORDER),
            $this->boolean(Feature::IS_FILTERABLE),
            $this->boolean(Feature::IS_VARIANT_AXIS),
        );
    }
}
