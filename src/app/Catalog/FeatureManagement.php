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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\CatalogColumns;
use Simplysmart\Shop\Models\Feature;
use Simplysmart\Shop\Models\FeatureValue;

/**
 * Zapis cech organizacji i ich wartości: nazwy w językach sklepu w `json_i18n`, nazwa robocza z pierwszego języka.
 * Cechy i wartości używanej przez produkt albo wariant nie da się usunąć — najpierw trzeba ją zdjąć z produktów.
 */
final readonly class FeatureManagement
{
    public function __construct(private ConnectionInterface $database) {}

    public function create(Organization $organization, FeatureData $data): Feature
    {
        $feature = (new Feature())->forceFill([Organization::FOREIGN_KEY => $organization->id]);
        $this->database->transaction(fn() => $this->fillFeature($feature, $data));

        return $feature;
    }

    public function update(Feature $feature, FeatureData $data): void
    {
        $this->database->transaction(fn() => $this->fillFeature($feature, $data));
    }

    /**
     * @throws ValidationException gdy któraś wartość cechy jest w użyciu
     */
    public function delete(Feature $feature): void
    {
        $valueIds = $feature->values()->pluck('id')->all();

        if ($this->inUse($valueIds)) {
            throw ValidationException::withMessages(['feature' => text('shop::admin.features.in_use')]);
        }

        $this->database->transaction(static function () use ($feature): void {
            $feature->values()->delete();
            $feature->delete();
        });
    }

    public function createValue(Feature $feature, FeatureData $data): FeatureValue
    {
        $value = (new FeatureValue())->forceFill([Feature::FOREIGN_KEY => $feature->id]);
        $this->database->transaction(fn() => $this->fillValue($value, $data));

        return $value;
    }

    public function updateValue(FeatureValue $value, FeatureData $data): void
    {
        $this->database->transaction(fn() => $this->fillValue($value, $data));
    }

    /**
     * @throws ValidationException gdy wartość jest w użyciu
     */
    public function deleteValue(FeatureValue $value): void
    {
        if ($this->inUse([$value->id])) {
            throw ValidationException::withMessages(['value' => text('shop::admin.features.value_in_use')]);
        }

        $this->database->transaction(static fn() => $value->delete());
    }

    private function fillFeature(Feature $feature, FeatureData $data): void
    {
        $siblings = Feature::query()->withoutGlobalScopes()->where(Organization::FOREIGN_KEY, $feature->organization_id);
        $feature->forceFill([
            ColumnNames::NAME => $data->workingName(),
            CatalogColumns::CODE => self::freeCode($siblings, $data->code, $feature->exists ? $feature->id : null),
            ColumnNames::JSON_I18N => $data->names,
            ColumnNames::SORT_ORDER => $data->sortOrder,
            Feature::IS_FILTERABLE => $data->filterable,
            Feature::IS_VARIANT_AXIS => $data->variantAxis,
        ])->save();
    }

    private function fillValue(FeatureValue $value, FeatureData $data): void
    {
        $siblings = FeatureValue::query()->withoutGlobalScopes()->where(Feature::FOREIGN_KEY, $value->feature_id);
        $value->forceFill([
            ColumnNames::NAME => $data->workingName(),
            CatalogColumns::CODE => self::freeCode($siblings, $data->code, $value->exists ? $value->id : null),
            ColumnNames::JSON_I18N => $data->names,
            ColumnNames::SORT_ORDER => $data->sortOrder,
            FeatureValue::COLOR => $data->color,
        ])->save();
    }

    /**
     * Kod wolny wśród rodzeństwa (z usuniętymi miękko — trzyma je unikalny indeks): podany albo z przyrostkiem `-2`, `-3`…
     *
     * @param Builder<Feature>|Builder<FeatureValue> $siblings
     */
    private static function freeCode(Builder $siblings, string $code, ?int $ignoreId): string
    {
        $base = substr($code, 0, CatalogColumns::CODE_MAX_LENGTH - 4);
        $candidate = $base;

        for ($suffix = 2; (clone $siblings)->where(CatalogColumns::CODE, $candidate)->when($ignoreId !== null, static fn($query) => $query->whereKeyNot($ignoreId))->exists(); $suffix++) {
            $candidate = "{$base}-{$suffix}";
        }

        return $candidate;
    }

    /**
     * @param array<mixed> $valueIds
     */
    private function inUse(array $valueIds): bool
    {
        if ($valueIds === []) {
            return false;
        }

        $table = $this->database->table(FeatureValue::PRODUCT_PIVOT);
        $table->whereIn(FeatureValue::FOREIGN_KEY, $valueIds);

        if ($table->exists()) {
            return true;
        }

        $table = $this->database->table(FeatureValue::VARIANT_PIVOT);
        $table->whereIn(FeatureValue::FOREIGN_KEY, $valueIds);

        return $table->exists();
    }
}
