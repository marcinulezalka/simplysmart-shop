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

namespace Simplysmart\Shop\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Shop\Models\ShopAccount;

/**
 * Profil klienta: imię i nazwisko oraz telefon kontaktowy (cyfry, spacje, myślniki, nawiasy, opcjonalny `+`).
 */
final class ProfileRequest extends FormRequest
{
    /** Telefon: opcjonalny `+`, potem 6–20 znaków z cyfr, spacji, myślników i nawiasów. */
    public const string PHONE_PATTERN = '/^\+?[0-9 ()-]{6,20}$/';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ColumnNames::NAME => ['required', 'string', 'max:160'],
            ShopAccount::PHONE => ['nullable', 'string', 'max:' . ShopAccount::PHONE_MAX_LENGTH, 'regex:' . self::PHONE_PATTERN],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ColumnNames::NAME => text_data('shop::' . ShopAccount::class, ColumnNames::NAME),
            ShopAccount::PHONE => text_data('shop::' . ShopAccount::class, ShopAccount::PHONE),
        ];
    }

    public function customerName(): string
    {
        return RequestInput::required($this, ColumnNames::NAME);
    }

    public function phone(): ?string
    {
        return RequestInput::text($this, ShopAccount::PHONE);
    }

    public function authorize(): bool
    {
        return true;
    }
}
