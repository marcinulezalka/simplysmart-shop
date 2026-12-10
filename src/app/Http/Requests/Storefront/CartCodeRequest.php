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

namespace Simplysmart\Shop\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Shop\Models\DiscountCode;

/**
 * Kod rabatowy wpisany w koszyku.
 */
final class CartCodeRequest extends FormRequest
{
    public const string CODE = 'code';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [self::CODE => ['required', 'string', 'max:' . DiscountCode::CODE_MAX_LENGTH]];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [self::CODE => text('shop::cart.code')];
    }

    public function code(): string
    {
        return RequestInput::required($this, self::CODE);
    }

    public function authorize(): bool
    {
        return true;
    }
}
