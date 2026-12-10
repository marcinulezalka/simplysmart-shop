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
use Simplysmart\Shop\Enums\Icon;
use Simplysmart\Shop\Enums\SectionStyle;
use Simplysmart\Shop\Enums\SectionType;
use Simplysmart\Shop\Models\PageSection;
use Simplysmart\Shop\Storefront\ProductSort;
use Simplysmart\Shop\Website\SectionData;
use Simplysmart\Shop\Website\SectionItem;

/**
 * Sekcja strony (ekran strony): rodzaj, widoczność, wygląd, kategoria (token z tej samej organizacji — rozwiązuje
 * kontroler), liczba pozycji, sortowanie produktów, adres przycisku, teksty w językach (`texts[<język>][heading|body|
 * link_label]`) i wyróżniki paska (`items[<n>][icon|title|text]`, tytuł i podpis w językach). Baner i promocja
 * wymagają nagłówka w języku domyślnym.
 */
final class SectionRequest extends AdminFormRequest
{
    public const string CATEGORY = 'category';

    public const string TEXTS = 'texts';

    /** Liczba wierszy wyróżników w formularzu. */
    public const int ITEM_SLOTS = 4;

    public const int HEADING_MAX_LENGTH = 160;

    public const int LINK_LABEL_MAX_LENGTH = 60;

    public const int ITEM_TEXT_MAX_LENGTH = 80;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            PageSection::TYPE => ['required', Rule::enum(SectionType::class)],
            ColumnNames::IS_ACTIVE => ['boolean'],
            PageSection::STYLE => ['required', Rule::enum(SectionStyle::class)],
            self::CATEGORY => ['nullable', 'string', 'max:64'],
            PageSection::ITEM_LIMIT => ['nullable', 'integer', 'min:1', 'max:' . PageSection::MAX_ITEM_LIMIT],
            PageSection::PRODUCT_SORT => ['nullable', Rule::enum(ProductSort::class)],
            PageSection::LINK_URL => ['nullable', 'string', 'max:' . PageSection::LINK_URL_MAX_LENGTH, 'regex:' . self::LINK_PATTERN],
            self::TEXTS => ['nullable', 'array'],
            PageSection::ITEMS => ['nullable', 'array', 'max:' . self::ITEM_SLOTS],
            PageSection::ITEMS . '.*.icon' => ['nullable', Rule::in(array_map(static fn(Icon $icon): string => $icon->value, Icon::sectionItems()))],
        ];

        foreach ($this->locales() as $locale) {
            $rules[self::TEXTS . ".{$locale}." . PageSection::HEADING] = ['nullable', 'string', 'max:' . self::HEADING_MAX_LENGTH];
            $rules[self::TEXTS . ".{$locale}." . PageSection::BODY] = ['nullable', 'string', 'max:' . self::DESCRIPTION_MAX_LENGTH];
            $rules[self::TEXTS . ".{$locale}." . PageSection::LINK_LABEL] = ['nullable', 'string', 'max:' . self::LINK_LABEL_MAX_LENGTH];
            $rules[PageSection::ITEMS . ".*.title.{$locale}"] = ['nullable', 'string', 'max:' . self::ITEM_TEXT_MAX_LENGTH];
            $rules[PageSection::ITEMS . ".*.text.{$locale}"] = ['nullable', 'string', 'max:' . self::ITEM_TEXT_MAX_LENGTH];
        }

        return $rules;
    }

    /**
     * @return list<\Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $type = SectionType::tryFrom((string) RequestInput::text($this, PageSection::TYPE));
            $field = self::TEXTS . '.' . $this->locales()[0] . '.' . PageSection::HEADING;

            if (in_array($type, [SectionType::Hero, SectionType::Promo], true) && RequestInput::text($this, $field) === null) {
                $validator->errors()->add($field, text('shop::admin.blocks.heading_required'));
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [
            PageSection::LINK_URL => text_data('shop::' . PageSection::class, PageSection::LINK_URL),
            PageSection::ITEM_LIMIT => text_data('shop::' . PageSection::class, PageSection::ITEM_LIMIT),
        ];

        foreach ($this->locales() as $locale) {
            foreach ([PageSection::HEADING, PageSection::BODY, PageSection::LINK_LABEL] as $field) {
                $attributes[self::TEXTS . ".{$locale}.{$field}"] = text("shop::admin.blocks.fields.{$field}") . " ({$locale})";
            }
        }

        return $attributes;
    }

    public function categoryToken(): ?string
    {
        return RequestInput::text($this, self::CATEGORY);
    }

    public function toSectionData(?int $categoryId): SectionData
    {
        return new SectionData(
            SectionType::from(RequestInput::required($this, PageSection::TYPE)),
            $this->boolean(ColumnNames::IS_ACTIVE),
            SectionStyle::from(RequestInput::required($this, PageSection::STYLE)),
            $categoryId,
            $this->filled(PageSection::ITEM_LIMIT) ? $this->integer(PageSection::ITEM_LIMIT) : PageSection::DEFAULT_ITEM_LIMIT,
            ProductSort::tryFrom((string) RequestInput::text($this, PageSection::PRODUCT_SORT)),
            RequestInput::text($this, PageSection::LINK_URL),
            $this->texts(),
            $this->items(),
        );
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function texts(): array
    {
        $texts = [];

        foreach ($this->locales() as $locale) {
            foreach ([PageSection::HEADING, PageSection::BODY, PageSection::LINK_LABEL] as $field) {
                $value = RequestInput::text($this, self::TEXTS . ".{$locale}.{$field}");

                if ($value !== null) {
                    $texts[$locale][$field] = $value;
                }
            }
        }

        return $texts;
    }

    /**
     * Wyróżniki z ikoną i tytułem w co najmniej jednym języku.
     *
     * @return list<SectionItem>
     */
    private function items(): array
    {
        $items = [];

        for ($slot = 0; $slot < self::ITEM_SLOTS; $slot++) {
            $icon = Icon::tryFrom((string) RequestInput::text($this, PageSection::ITEMS . ".{$slot}.icon"));
            $titles = [];
            $texts = [];

            foreach ($this->locales() as $locale) {
                $title = RequestInput::text($this, PageSection::ITEMS . ".{$slot}.title.{$locale}");
                $text = RequestInput::text($this, PageSection::ITEMS . ".{$slot}.text.{$locale}");

                if ($title !== null) {
                    $titles[$locale] = $title;
                }

                if ($text !== null) {
                    $texts[$locale] = $text;
                }
            }

            if ($icon !== null && $titles !== []) {
                $items[] = new SectionItem($icon, $titles, $texts);
            }
        }

        return $items;
    }
}
