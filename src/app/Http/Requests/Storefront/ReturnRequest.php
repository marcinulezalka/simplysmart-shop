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
use Illuminate\Validation\Rule;
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Shop\Enums\ReturnReason;
use Simplysmart\Shop\Models\CartItem;
use Simplysmart\Shop\Models\OrderReturn;
use Simplysmart\Shop\Returns\ReturnData;

/**
 * Zgłoszenie zwrotu: sztuki do zwrotu (`quantities[<id pozycji zamówienia>]`), powód, uwagi i konto do zwrotu (numer
 * rachunku: litery kraju i cyfry, spacje pomijane — sprawdza go Returns\OrderReturns przy zamówieniu za pobraniem).
 */
final class ReturnRequest extends FormRequest
{
    public const string QUANTITIES = 'quantities';

    public const string REASON = 'reason';

    public const string NOTE = 'note';

    public const string BANK_ACCOUNT = 'bank_account';

    public const string ACCOUNT_PATTERN = '/^([A-Z]{2})?\d{10,32}$/';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            self::QUANTITIES => ['required', 'array'],
            self::QUANTITIES . '.*' => ['nullable', 'integer', 'min:0', 'max:' . CartItem::MAX_QUANTITY],
            self::REASON => ['required', Rule::enum(ReturnReason::class)],
            self::NOTE => ['nullable', 'string', 'max:' . OrderReturn::NOTE_MAX_LENGTH],
            self::BANK_ACCOUNT => ['nullable', 'string', 'max:' . OrderReturn::BANK_ACCOUNT_MAX_LENGTH, 'regex:' . self::ACCOUNT_PATTERN],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            self::REASON => text('shop::returns.reason'),
            self::NOTE => text('shop::returns.note'),
            self::BANK_ACCOUNT => text('shop::returns.bank_account'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $account = $this->input(self::BANK_ACCOUNT);
        if (is_string($account)) {
            $this->merge([self::BANK_ACCOUNT => strtoupper(str_replace([' ', '-'], '', $account))]);
        }
    }

    public function toReturnData(): ReturnData
    {
        $quantities = [];
        $input = $this->input(self::QUANTITIES);
        foreach (is_array($input) ? $input : [] as $itemId => $quantity) {
            if (is_numeric($itemId) && is_numeric($quantity) && (int) $quantity > 0) {
                $quantities[(int) $itemId] = (int) $quantity;
            }
        }

        return new ReturnData(
            $quantities,
            ReturnReason::from(RequestInput::required($this, self::REASON)),
            RequestInput::text($this, self::NOTE),
            RequestInput::text($this, self::BANK_ACCOUNT),
        );
    }

    public function authorize(): bool
    {
        return true;
    }
}
