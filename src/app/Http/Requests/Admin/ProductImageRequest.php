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

use Illuminate\Http\UploadedFile;
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Shop\Catalog\ProductImages;
use Simplysmart\Shop\Models\ProductImage;
use Simplysmart\Shop\Models\Variant;

/**
 * Zdjęcie produktu: plik sprawdzony regułami Catalog\ProductImages (typ, rozmiar i wymiary — przed dekodowaniem),
 * opcjonalny wariant (token — rozwiązuje kontroler w produkcie) i tekst alternatywny w językach sklepu (`alt[<język>]`).
 */
final class ProductImageRequest extends AdminFormRequest
{
    public const string IMAGE = 'image';

    public const string VARIANT = 'variant';

    public const string ALT = 'alt';

    public const int ALT_MAX_LENGTH = 255;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            self::IMAGE => $this->container->make(ProductImages::class)->rules(),
            self::VARIANT => ['nullable', 'string', 'max:64'],
            self::ALT => ['nullable', 'array'],
        ];

        foreach ($this->locales() as $locale) {
            $rules[self::ALT . '.' . $locale] = ['nullable', 'string', 'max:' . self::ALT_MAX_LENGTH];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [self::IMAGE => text('shop::admin.images.file'), self::VARIANT => text_data('shop::' . ProductImage::class, Variant::FOREIGN_KEY)];

        foreach ($this->locales() as $locale) {
            $attributes[self::ALT . '.' . $locale] = text('shop::admin.images.alt') . " ({$locale})";
        }

        return $attributes;
    }

    public function upload(): UploadedFile
    {
        $file = $this->file(self::IMAGE);

        return $file instanceof UploadedFile ? $file : throw new \LogicException('Brak zwalidowanego pliku zdjęcia.');
    }

    public function variantToken(): ?string
    {
        return RequestInput::text($this, self::VARIANT);
    }

    /**
     * Tekst alternatywny w językach z wypełnionym polem.
     *
     * @return array<string, string>
     */
    public function alt(): array
    {
        $alt = [];

        foreach ($this->locales() as $locale) {
            $text = RequestInput::text($this, self::ALT . '.' . $locale);

            if ($text !== null) {
                $alt[$locale] = $text;
            }
        }

        return $alt;
    }
}
