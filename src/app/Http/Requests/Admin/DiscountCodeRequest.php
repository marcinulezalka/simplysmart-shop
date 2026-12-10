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

use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Discounts\DiscountCodeData;
use Simplysmart\Shop\Enums\DiscountType;
use Simplysmart\Shop\Models\DiscountCode;
use Simplysmart\Shop\Support\Money;

/**
 * Kod rabatowy (ekran „Kody rabatowe”): opis, kod unikalny w organizacji (wielkie litery, cyfry, myślniki), rodzaj,
 * wartość (procent 1–100 albo kwota w złotych; przy darmowej dostawie pomijana), próg wartości produktów w złotych,
 * okres ważności (koniec nie przed początkiem) i włączenie.
 */
final class DiscountCodeRequest extends AdminFormRequest
{
    public const string CODE_PATTERN = '/^[A-Z0-9][A-Z0-9-]*$/';

    /** Wartość kodu w polu formularza: procent albo kwota w złotych. */
    public const string AMOUNT = 'amount';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $code = $this->route('code');
        $unique = Rule::unique(DiscountCode::TABLE, DiscountCode::CODE)->where(Organization::FOREIGN_KEY, $this->organization()->id);

        return [
            ColumnNames::NAME => ['required', 'string', 'max:255'],
            DiscountCode::CODE => ['required', 'string', 'max:' . DiscountCode::CODE_MAX_LENGTH, 'regex:' . self::CODE_PATTERN, is_string($code) ? $unique->ignore($code, ColumnNames::TOKEN) : $unique],
            DiscountCode::TYPE => ['required', Rule::enum(DiscountType::class)],
            self::AMOUNT => match ($this->type()) {
                DiscountType::Percent => ['required', 'integer', 'min:1', 'max:' . DiscountCode::MAX_PERCENT],
                DiscountType::Amount => ['required', 'string', 'regex:' . Money::PATTERN],
                default => ['nullable'],
            },
            DiscountCode::MIN_ORDER_VALUE => ['nullable', 'string', 'regex:' . Money::PATTERN],
            DiscountCode::STARTS_AT => ['nullable', 'date'],
            DiscountCode::ENDS_AT => ['nullable', 'date'],
            ColumnNames::IS_ACTIVE => ['boolean'],
        ];
    }

    /**
     * @return list<\Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $starts = $this->dateInput(DiscountCode::STARTS_AT);
            $ends = $this->dateInput(DiscountCode::ENDS_AT);
            if ($starts !== null && $ends !== null && $ends->lessThan($starts)) {
                $validator->errors()->add(DiscountCode::ENDS_AT, text('shop::admin.discounts.ends_before_start'));
            }
            if ($this->type() === DiscountType::Amount && (Money::parse(RequestInput::text($this, self::AMOUNT)) ?? 0) <= 0) {
                $validator->errors()->add(self::AMOUNT, text('shop::admin.discounts.amount_positive'));
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $label = static fn(string $field): string => text_data('shop::' . DiscountCode::class, $field);

        return [
            ColumnNames::NAME => $label(ColumnNames::NAME),
            DiscountCode::CODE => $label(DiscountCode::CODE),
            DiscountCode::TYPE => $label(DiscountCode::TYPE),
            self::AMOUNT => $label(DiscountCode::VALUE),
            DiscountCode::MIN_ORDER_VALUE => $label(DiscountCode::MIN_ORDER_VALUE),
            DiscountCode::STARTS_AT => $label(DiscountCode::STARTS_AT),
            DiscountCode::ENDS_AT => $label(DiscountCode::ENDS_AT),
        ];
    }

    protected function prepareForValidation(): void
    {
        $code = $this->input(DiscountCode::CODE);
        if (is_string($code)) {
            $this->merge([DiscountCode::CODE => mb_strtoupper(trim($code))]);
        }
    }

    public function toDiscountCodeData(): DiscountCodeData
    {
        $type = $this->type() ?? DiscountType::Percent;

        return new DiscountCodeData(
            RequestInput::required($this, ColumnNames::NAME),
            RequestInput::required($this, DiscountCode::CODE),
            $type,
            match ($type) {
                DiscountType::Percent => $this->integer(self::AMOUNT),
                DiscountType::Amount => Money::parse(RequestInput::text($this, self::AMOUNT)) ?? 0,
                DiscountType::FreeShipping => 0,
            },
            Money::parse(RequestInput::text($this, DiscountCode::MIN_ORDER_VALUE)),
            $this->dateInput(DiscountCode::STARTS_AT),
            $this->dateInput(DiscountCode::ENDS_AT),
            $this->boolean(ColumnNames::IS_ACTIVE),
        );
    }

    private function type(): ?DiscountType
    {
        $type = $this->input(DiscountCode::TYPE);

        return is_string($type) ? DiscountType::tryFrom($type) : null;
    }

    private function dateInput(string $field): ?CarbonImmutable
    {
        $value = RequestInput::text($this, $field);

        return $value === null || strtotime($value) === false ? null : CarbonImmutable::parse($value);
    }
}
