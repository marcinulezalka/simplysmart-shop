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
use Simplysmart\Shop\Inventory\WarehouseData;
use Simplysmart\Shop\Models\Warehouse;

/**
 * Magazyn (ekran „Magazyny”): nazwa, kod unikalny w organizacji (wielkie litery, cyfry, myślniki), czy liczy się do
 * stanu witryny, czy jest domyślny i kolejność.
 */
final class WarehouseRequest extends AdminFormRequest
{
    public const string CODE_PATTERN = '/^[A-Z0-9][A-Z0-9-]*$/';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $warehouse = $this->route('warehouse');
        $unique = Rule::unique(Warehouse::TABLE, Warehouse::CODE)->where(Organization::FOREIGN_KEY, $this->organization()->id);

        return [
            ColumnNames::NAME => ['required', 'string', 'max:255'],
            Warehouse::CODE => ['required', 'string', 'max:' . Warehouse::CODE_MAX_LENGTH, 'regex:' . self::CODE_PATTERN, is_string($warehouse) ? $unique->ignore($warehouse, ColumnNames::TOKEN) : $unique],
            Warehouse::IS_SELLABLE => ['boolean'],
            ColumnNames::IS_DEFAULT => ['boolean'],
            ColumnNames::SORT_ORDER => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ColumnNames::NAME => text_data('shop::' . Warehouse::class, ColumnNames::NAME),
            Warehouse::CODE => text_data('shop::' . Warehouse::class, Warehouse::CODE),
        ];
    }

    protected function prepareForValidation(): void
    {
        $code = $this->input(Warehouse::CODE);

        if (is_string($code)) {
            $this->merge([Warehouse::CODE => mb_strtoupper(trim($code))]);
        }
    }

    public function toWarehouseData(): WarehouseData
    {
        return new WarehouseData(
            RequestInput::required($this, ColumnNames::NAME),
            RequestInput::required($this, Warehouse::CODE),
            $this->boolean(Warehouse::IS_SELLABLE),
            $this->boolean(ColumnNames::IS_DEFAULT),
            $this->integer(ColumnNames::SORT_ORDER),
        );
    }
}
