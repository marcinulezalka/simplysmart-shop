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
use Simplysmart\Shop\Catalog\FeatureData;
use Simplysmart\Shop\Catalog\Slugs;
use Simplysmart\Shop\Models\CatalogColumns;
use Simplysmart\Shop\Models\Feature;
use Simplysmart\Shop\Models\FeatureValue;
use Simplysmart\Shop\Queries\FeatureList;
use Simplysmart\Shop\Support\AdminContext;

/**
 * Wartość cechy (ekran „Cechy”): kod unikalny w cesze (pusty — z nazwy), nazwy w językach sklepu, kolejność i kolor
 * próbnika `#rrggbb`. Cechę daje trasa (`feature` przy dodaniu, `value` przy zmianie).
 */
final class FeatureValueRequest extends AdminFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $unique = Rule::unique(FeatureValue::TABLE, CatalogColumns::CODE)->where(Feature::FOREIGN_KEY, $this->featureId());
        $value = $this->route('value');

        return [
            CatalogColumns::CODE => ['nullable', 'string', 'max:' . CatalogColumns::CODE_MAX_LENGTH, 'regex:' . self::CODE_PATTERN, is_string($value) ? $unique->ignore($value, ColumnNames::TOKEN) : $unique],
            ColumnNames::SORT_ORDER => ['nullable', 'integer', 'min:0', 'max:9999'],
            FeatureValue::COLOR => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            ...$this->nameRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [CatalogColumns::CODE => text_data('shop::' . FeatureValue::class, CatalogColumns::CODE), ...$this->contentAttributes()];
    }

    public function toValueData(): FeatureData
    {
        $names = $this->names();
        $color = RequestInput::text($this, FeatureValue::COLOR);

        return new FeatureData(
            RequestInput::text($this, CatalogColumns::CODE) ?? Slugs::make($names[array_key_first($names)]),
            $names,
            $this->integer(ColumnNames::SORT_ORDER),
            color: $color === null ? null : strtolower($color),
        );
    }

    private function featureId(): int
    {
        $features = $this->container->make(FeatureList::class);
        $organization = $this->container->make(AdminContext::class)->organization();
        $feature = $this->route('feature');
        $value = $this->route('value');

        $id = match (true) {
            is_string($feature) => $features->find($organization, $feature)?->id,
            is_string($value) => $features->findValue($organization, $value)?->feature_id,
            default => null,
        };

        return $id ?? 0;
    }
}
