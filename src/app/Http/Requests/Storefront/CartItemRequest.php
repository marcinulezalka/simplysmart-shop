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
use Simplysmart\Shop\Models\CartItem;

/**
 * Pozycja koszyka: wariant (token — przy dodaniu; przy zmianie jest w adresie) i ilość (przy dodaniu co najmniej 1,
 * przy zmianie 0 usuwa pozycję; najwyżej CartItem::MAX_QUANTITY).
 */
final class CartItemRequest extends FormRequest
{
    public const string VARIANT = 'variant';

    public const string QUANTITY = 'quantity';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $adding = $this->route(self::VARIANT) === null;

        return [
            self::VARIANT => $adding ? ['required', 'string', 'max:64'] : ['prohibited'],
            self::QUANTITY => ['required', 'integer', 'min:' . ($adding ? 1 : 0), 'max:' . CartItem::MAX_QUANTITY],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [self::QUANTITY => text('shop::cart.quantity')];
    }

    public function variantToken(): string
    {
        $route = $this->route(self::VARIANT);

        return is_string($route) ? $route : RequestInput::required($this, self::VARIANT);
    }

    public function quantity(): int
    {
        return $this->integer(self::QUANTITY);
    }

    public function authorize(): bool
    {
        return true;
    }
}
