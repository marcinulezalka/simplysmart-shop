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

/**
 * Rejestracja klienta: imię i nazwisko, e-mail i akceptacja regulaminu z polityką prywatności (wymagana).
 */
final class RegisterRequest extends FormRequest
{
    public const string EMAIL = 'email';

    public const string TERMS = 'terms';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ColumnNames::NAME => ['required', 'string', 'max:160'],
            self::EMAIL => ['required', 'string', 'email:rfc', 'max:255'],
            self::TERMS => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ColumnNames::NAME => text('shop::account.register.name'),
            self::EMAIL => text('shop::account.register.email'),
            self::TERMS => text('shop::account.register.terms_attribute'),
        ];
    }

    public function customerName(): string
    {
        return RequestInput::required($this, ColumnNames::NAME);
    }

    public function email(): string
    {
        return RequestInput::required($this, self::EMAIL);
    }

    public function authorize(): bool
    {
        return true;
    }
}
