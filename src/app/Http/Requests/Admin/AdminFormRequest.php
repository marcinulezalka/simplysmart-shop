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
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Shop\Catalog\CatalogSettings;
use Simplysmart\Shop\Catalog\LocaleContent;
use Simplysmart\Shop\Models\CatalogColumns;
use Simplysmart\Shop\Models\ProductTranslation;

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

    /** Najdłuższy opis (HTML) w znakach. */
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

    public function authorize(): bool
    {
        return true;
    }
}
