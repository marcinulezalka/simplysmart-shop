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
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Shop\Models\FooterLink;
use Simplysmart\Shop\Models\Page;
use Simplysmart\Shop\Website\FooterLinkData;

/**
 * Odnośnik stopki (ekran „Stopka”): etykieta w językach sklepu, cel — strona witryny (token z tej samej organizacji —
 * rozwiązuje kontroler) albo adres (`/ścieżka` albo `https://…`; jedno z dwóch wymagane), widoczność i kolejność.
 */
final class FooterLinkRequest extends AdminFormRequest
{
    public const string PAGE = 'page';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->nameRules(),
            self::PAGE => ['nullable', 'string', 'max:64'],
            FooterLink::URL => ['nullable', 'string', 'max:500', 'regex:' . self::LINK_PATTERN],
            ColumnNames::IS_ACTIVE => ['boolean'],
            ColumnNames::SORT_ORDER => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * @return list<\Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->pageToken() === null && RequestInput::text($this, FooterLink::URL) === null) {
                $validator->errors()->add(FooterLink::URL, text('shop::admin.footer.target_required'));
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...$this->contentAttributes(),
            self::PAGE => text_data('shop::' . FooterLink::class, Page::FOREIGN_KEY),
            FooterLink::URL => text_data('shop::' . FooterLink::class, FooterLink::URL),
        ];
    }

    public function pageToken(): ?string
    {
        return RequestInput::text($this, self::PAGE);
    }

    public function toFooterLinkData(?int $pageId): FooterLinkData
    {
        return new FooterLinkData(
            $this->names(),
            $pageId,
            RequestInput::text($this, FooterLink::URL),
            $this->boolean(ColumnNames::IS_ACTIVE),
            $this->integer(ColumnNames::SORT_ORDER),
        );
    }
}
