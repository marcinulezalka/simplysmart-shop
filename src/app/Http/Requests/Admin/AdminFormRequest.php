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

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Catalog\CatalogSettings;
use Simplysmart\Shop\Catalog\LocaleContent;
use Simplysmart\Shop\Catalog\VariantData;
use Simplysmart\Shop\Models\CatalogColumns;
use Simplysmart\Shop\Models\ProductTranslation;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Support\AdminContext;
use Simplysmart\Shop\Support\Money;

/**
 * Formularz panelu `/admiro`: treść w językach sklepu w polach `content[<język>][<pole>]` (nazwa w języku domyślnym
 * wymagana, w pozostałych — pusta pomija język), nazwy w językach w `names[<język>]`, reguły kodu i odczyt pól.
 * Uprawnienia sprawdza middleware trasy.
 */
abstract class AdminFormRequest extends FormRequest
{
    public const string CONTENT = 'content';

    public const string NAMES = 'names';

    public const string SHORT_DESCRIPTION = ProductTranslation::SHORT_DESCRIPTION;

    /** Kod cechy i wartości: małe litery, cyfry i myślniki. */
    public const string CODE_PATTERN = '/^[a-z0-9][a-z0-9-]*$/';

    /** Wartości cech rozróżniających wariant (tokeny). */
    public const string VALUES = 'values';

    /** SKU: litery, cyfry, kropki, myślniki, podkreślenia i ukośniki, od litery albo cyfry. */
    public const string SKU_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._\/-]*$/';

    /** Najcięższy wariant w gramach. */
    public const int WEIGHT_MAX = 1_000_000;

    /** Adres odnośnika witryny: ścieżka w sklepie (`/kategoria/buty`, bez `//`) albo pełny adres http(s). */
    public const string LINK_PATTERN = '#^(/(?!/)\S*|https?://\S+)$#';

    /** Najdłuższy opis (Markdown) w znakach. */
    public const int DESCRIPTION_MAX_LENGTH = 20000;

    /**
     * @return non-empty-list<string>
     */
    protected function locales(): array
    {
        return $this->container->make(CatalogSettings::class)->locales();
    }

    /**
     * Reguły pól treści w językach sklepu.
     *
     * @return array<string, list<string>>
     */
    protected function contentRules(bool $withShortDescription = false): array
    {
        $rules = [self::CONTENT => ['required', 'array']];

        foreach ($this->locales() as $index => $locale) {
            $prefix = self::CONTENT . '.' . $locale . '.';
            $rules[$prefix . 'name'] = [$index === 0 ? 'required' : 'nullable', 'string', 'max:255'];
            $rules[$prefix . CatalogColumns::SLUG] = ['nullable', 'string', 'max:' . CatalogColumns::SLUG_MAX_LENGTH, 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'];
            $rules[$prefix . CatalogColumns::DESCRIPTION] = ['nullable', 'string', 'max:' . self::DESCRIPTION_MAX_LENGTH];
            $rules[$prefix . CatalogColumns::SEO_TITLE] = ['nullable', 'string', 'max:' . CatalogColumns::SEO_TITLE_MAX_LENGTH];
            $rules[$prefix . CatalogColumns::SEO_DESCRIPTION] = ['nullable', 'string', 'max:' . CatalogColumns::SEO_DESCRIPTION_MAX_LENGTH];

            if ($withShortDescription) {
                $rules[$prefix . self::SHORT_DESCRIPTION] = ['nullable', 'string', 'max:' . ProductTranslation::SHORT_DESCRIPTION_MAX_LENGTH];
            }
        }

        return $rules;
    }

    /**
     * Reguły nazw w językach sklepu (`names[<język>]`, język domyślny wymagany).
     *
     * @return array<string, list<string>>
     */
    protected function nameRules(): array
    {
        $rules = [self::NAMES => ['required', 'array']];

        foreach ($this->locales() as $index => $locale) {
            $rules[self::NAMES . '.' . $locale] = [$index === 0 ? 'required' : 'nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    /**
     * Treść w językach z wypełnioną nazwą.
     *
     * @return array<string, LocaleContent>
     */
    public function contents(): array
    {
        $contents = [];

        foreach ($this->locales() as $locale) {
            $field = static fn(string $name): string => self::CONTENT . '.' . $locale . '.' . $name;
            $name = RequestInput::text($this, $field('name'));

            if ($name !== null) {
                $contents[$locale] = new LocaleContent(
                    $name,
                    RequestInput::text($this, $field(CatalogColumns::SLUG)),
                    RequestInput::text($this, $field(CatalogColumns::DESCRIPTION)),
                    RequestInput::text($this, $field(CatalogColumns::SEO_TITLE)),
                    RequestInput::text($this, $field(CatalogColumns::SEO_DESCRIPTION)),
                    RequestInput::text($this, $field(self::SHORT_DESCRIPTION)),
                );
            }
        }

        return $contents;
    }

    /**
     * Nazwy w językach z wypełnionym polem; język domyślny jest wymagany regułami, więc lista nie jest pusta.
     *
     * @return non-empty-array<string, string>
     */
    public function names(): array
    {
        $names = [];

        foreach ($this->locales() as $locale) {
            $name = RequestInput::text($this, self::NAMES . '.' . $locale);

            if ($name !== null) {
                $names[$locale] = $name;
            }
        }

        return $names === [] ? [$this->locales()[0] => ''] : $names;
    }

    /**
     * @return array<string, string>
     */
    protected function contentAttributes(): array
    {
        $attributes = [];

        foreach ($this->locales() as $locale) {
            foreach (['name', CatalogColumns::SLUG, CatalogColumns::DESCRIPTION, CatalogColumns::SEO_TITLE, CatalogColumns::SEO_DESCRIPTION, self::SHORT_DESCRIPTION] as $field) {
                $attributes[self::CONTENT . ".{$locale}.{$field}"] = text_data('shop::' . ProductTranslation::class, $field) . " ({$locale})";
            }

            $attributes[self::NAMES . ".{$locale}"] = text('shop::admin.fields.name') . " ({$locale})";
        }

        return $attributes;
    }

    /**
     * Reguły pól wariantu: SKU unikalne w organizacji (bez wariantu $ignoreToken), EAN, kwoty w złotych, waga
     * w gramach, widoczność i wartości cech rozróżniających.
     *
     * @return array<string, mixed>
     */
    protected function variantRules(?string $ignoreToken = null): array
    {
        $unique = Rule::unique(Variant::TABLE, Variant::SKU)->where(Organization::FOREIGN_KEY, $this->organization()->id);

        return [
            Variant::SKU => ['required', 'string', 'max:' . Variant::SKU_MAX_LENGTH, 'regex:' . self::SKU_PATTERN, $ignoreToken === null ? $unique : $unique->ignore($ignoreToken, ColumnNames::TOKEN)],
            Variant::EAN => ['nullable', 'string', 'regex:/^\d{8,14}$/'],
            CatalogColumns::PRICE => ['required', 'string', 'regex:' . Money::PATTERN],
            Variant::COMPARE_AT_PRICE => ['nullable', 'string', 'regex:' . Money::PATTERN],
            Variant::WEIGHT => ['nullable', 'integer', 'min:0', 'max:' . self::WEIGHT_MAX],
            Variant::ALLOW_BACKORDER => ['boolean'],
            Variant::SAFETY_STOCK => ['nullable', 'integer', 'min:0', 'max:' . Variant::SAFETY_STOCK_MAX],
            self::VALUES => ['nullable', 'array'],
            self::VALUES . '.*' => ['string', 'max:64'],
        ];
    }

    /**
     * Cena przed obniżką musi być wyższa od ceny (inaczej witryna pokazałaby fałszywą promocję).
     */
    protected function checkCompareAtPrice(Validator $validator): void
    {
        $price = Money::parse(RequestInput::text($this, CatalogColumns::PRICE));
        $compareAt = Money::parse(RequestInput::text($this, Variant::COMPARE_AT_PRICE));

        if ($price !== null && $compareAt !== null && $compareAt <= $price) {
            $validator->errors()->add(Variant::COMPARE_AT_PRICE, text('shop::admin.products.compare_at_too_low'));
        }
    }

    /**
     * @return array<string, string>
     */
    protected function variantAttributes(): array
    {
        $attributes = [];

        foreach ([Variant::SKU, Variant::EAN, CatalogColumns::PRICE, Variant::COMPARE_AT_PRICE, Variant::WEIGHT] as $field) {
            $attributes[$field] = text_data('shop::' . Variant::class, $field);
        }

        return $attributes;
    }

    /**
     * Wariant z pól formularza (zwalidowanych variantRules()).
     *
     * @param list<int> $axisValueIds
     */
    protected function variantData(bool $active, array $axisValueIds = []): VariantData
    {
        return new VariantData(
            RequestInput::required($this, Variant::SKU),
            RequestInput::text($this, Variant::EAN),
            Money::parse(RequestInput::text($this, CatalogColumns::PRICE)) ?? 0,
            Money::parse(RequestInput::text($this, Variant::COMPARE_AT_PRICE)),
            $this->filled(Variant::WEIGHT) ? $this->integer(Variant::WEIGHT) : null,
            $active,
            $axisValueIds,
            $this->boolean(Variant::ALLOW_BACKORDER),
            $this->filled(Variant::SAFETY_STOCK) ? $this->integer(Variant::SAFETY_STOCK) : null,
        );
    }

    /**
     * Tokeny z pola tablicowego (puste i nie-tekstowe pomija).
     *
     * @return list<string>
     */
    public function tokens(string $field): array
    {
        $values = $this->input($field);

        return is_array($values) ? array_values(array_filter($values, static fn(mixed $value): bool => is_string($value) && $value !== '')) : [];
    }

    protected function organization(): Organization
    {
        return $this->container->make(AdminContext::class)->organization();
    }

    public function authorize(): bool
    {
        return true;
    }
}
