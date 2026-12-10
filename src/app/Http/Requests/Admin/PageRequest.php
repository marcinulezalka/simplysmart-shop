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
use Simplysmart\Shop\Models\Page;
use Simplysmart\Shop\Website\PageData;

/**
 * Strona witryny (ekran „Strony”): nazwa robocza, publikacja, strona główna, kolejność i treść w językach sklepu
 * (tytuł, slug, wstęp, SEO).
 */
final class PageRequest extends AdminFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ColumnNames::NAME => ['required', 'string', 'max:255'],
            ColumnNames::IS_ACTIVE => ['boolean'],
            ColumnNames::IS_DEFAULT => ['boolean'],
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
            ColumnNames::NAME => text_data('shop::' . Page::class, ColumnNames::NAME),
            ...$this->contentAttributes(),
        ];
    }

    public function toPageData(): PageData
    {
        return new PageData(
            RequestInput::required($this, ColumnNames::NAME),
            $this->boolean(ColumnNames::IS_ACTIVE),
            $this->boolean(ColumnNames::IS_DEFAULT),
            $this->integer(ColumnNames::SORT_ORDER),
            $this->contents(),
        );
    }
}
