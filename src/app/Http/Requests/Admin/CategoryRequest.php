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

use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Shop\Catalog\CategoryData;
use Simplysmart\Shop\Models\Category;

/**
 * Kategoria (ekran „Kategorie”): nazwa robocza, kategoria nadrzędna (token z tej samej organizacji — rozwiązuje
 * kontroler), widoczność, kolejność i treść w językach sklepu.
 */
final class CategoryRequest extends AdminFormRequest
{
    public const string PARENT = 'parent';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ColumnNames::NAME => ['required', 'string', 'max:255'],
            self::PARENT => ['nullable', 'string', 'max:64'],
            ColumnNames::IS_ACTIVE => ['boolean'],
            ColumnNames::SORT_ORDER => ['nullable', 'integer', 'min:0', 'max:9999'],
            ...$this->contentRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ColumnNames::NAME => text_data('shop::' . Category::class, ColumnNames::NAME),
            self::PARENT => text_data('shop::' . Category::class, ColumnNames::PARENT_ID),
            ...$this->contentAttributes(),
        ];
    }

    public function parentToken(): ?string
    {
        return RequestInput::text($this, self::PARENT);
    }

    public function toCategoryData(?int $parentId): CategoryData
    {
        return new CategoryData(
            RequestInput::required($this, ColumnNames::NAME),
            $parentId,
            $this->boolean(ColumnNames::IS_ACTIVE),
            $this->integer(ColumnNames::SORT_ORDER),
            $this->contents(),
        );
    }
}
