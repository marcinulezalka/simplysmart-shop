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
use Simplysmart\Shop\Customers\CountryOptions;
use Simplysmart\Shop\Enums\ShippingCarrier;
use Simplysmart\Shop\Models\ShippingMethod;
use Simplysmart\Shop\Shipping\ShippingMethodData;
use Simplysmart\Shop\Shipping\ShippingRateData;
use Simplysmart\Shop\Support\Money;

/**
 * Metoda dostawy (ekran „Metody dostawy”): nazwy w językach sklepu, przewoźnik i jego usługa (Polkurier — kod
 * przewoźnika, Apaczka — numer usługi, InPost paczkomat — sposób nadania), punkt odbioru, pobranie z dopłatą w złotych,
 * darmowa dostawa od kwoty, domyślna paczka (cm, szablon paczkomatu), ceny w wierszach `rates[n][country|max_weight|
 * price]` (wiersz bez kraju i ceny jest pomijany), widoczność i kolejność.
 */
final class ShippingMethodRequest extends AdminFormRequest
{
    public const string RATES = 'rates';

    /** Najcięższa paczka w progu w gramach i najdłuższy bok w cm. */
    public const int MAX_WEIGHT = 1_000_000;

    public const int MAX_DIMENSION = 300;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->nameRules(),
            ShippingMethod::CARRIER => ['required', Rule::enum(ShippingCarrier::class)],
            ShippingMethod::CARRIER_SERVICE => ['nullable', 'string', 'max:' . ShippingMethod::CARRIER_SERVICE_MAX_LENGTH, Rule::requiredIf(fn(): bool => in_array($this->input(ShippingMethod::CARRIER), [ShippingCarrier::Polkurier->value, ShippingCarrier::Apaczka->value], true))],
            ShippingMethod::REQUIRES_POINT => ['boolean'],
            ShippingMethod::COD_ALLOWED => ['boolean'],
            ShippingMethod::COD_FEE => ['nullable', 'string', 'regex:' . Money::PATTERN],
            ShippingMethod::FREE_FROM => ['nullable', 'string', 'regex:' . Money::PATTERN],
            ShippingMethod::PARCEL_LENGTH => ['nullable', 'integer', 'min:1', 'max:' . self::MAX_DIMENSION],
            ShippingMethod::PARCEL_WIDTH => ['nullable', 'integer', 'min:1', 'max:' . self::MAX_DIMENSION],
            ShippingMethod::PARCEL_HEIGHT => ['nullable', 'integer', 'min:1', 'max:' . self::MAX_DIMENSION],
            ShippingMethod::PARCEL_TEMPLATE => ['nullable', Rule::in(ShippingMethod::PARCEL_TEMPLATES)],
            self::RATES => ['nullable', 'array', 'max:100'],
            self::RATES . '.*.country' => ['nullable', 'string', 'max:64'],
            self::RATES . '.*.max_weight' => ['nullable', 'integer', 'min:1', 'max:' . self::MAX_WEIGHT],
            self::RATES . '.*.price' => ['nullable', 'string', 'regex:' . Money::PATTERN],
            ColumnNames::IS_ACTIVE => ['boolean'],
            ColumnNames::SORT_ORDER => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * @return list<\Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            foreach ($this->rateRows() as $index => [$country, , $price]) {
                if (($country === null) !== ($price === null)) {
                    $validator->errors()->add(self::RATES . ".{$index}.price", text('shop::admin.shipping.rate_incomplete'));
                }
                if ($country !== null && $this->countries()->find($country) === null) {
                    $validator->errors()->add(self::RATES . ".{$index}.country", text('shop::account.addresses.country_missing'));
                }
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $label = static fn(string $field): string => text_data('shop::' . ShippingMethod::class, $field);

        return [
            ...$this->contentAttributes(),
            ShippingMethod::CARRIER => $label(ShippingMethod::CARRIER),
            ShippingMethod::CARRIER_SERVICE => $label(ShippingMethod::CARRIER_SERVICE),
            ShippingMethod::COD_FEE => $label(ShippingMethod::COD_FEE),
            ShippingMethod::FREE_FROM => $label(ShippingMethod::FREE_FROM),
        ];
    }

    public function toShippingMethodData(): ShippingMethodData
    {
        $rates = [];
        foreach ($this->rateRows() as [$country, $maxWeight, $price]) {
            $record = $country === null ? null : $this->countries()->find($country);
            if ($record !== null && $price !== null) {
                $rates[] = new ShippingRateData($record->id, $maxWeight, Money::parse($price) ?? 0);
            }
        }
        $integer = fn(string $field): ?int => $this->filled($field) ? $this->integer($field) : null;

        return new ShippingMethodData(
            $this->names(),
            ShippingCarrier::from(RequestInput::required($this, ShippingMethod::CARRIER)),
            RequestInput::text($this, ShippingMethod::CARRIER_SERVICE),
            $this->boolean(ShippingMethod::REQUIRES_POINT),
            $this->boolean(ShippingMethod::COD_ALLOWED),
            Money::parse(RequestInput::text($this, ShippingMethod::COD_FEE)) ?? 0,
            Money::parse(RequestInput::text($this, ShippingMethod::FREE_FROM)),
            $integer(ShippingMethod::PARCEL_LENGTH),
            $integer(ShippingMethod::PARCEL_WIDTH),
            $integer(ShippingMethod::PARCEL_HEIGHT),
            RequestInput::text($this, ShippingMethod::PARCEL_TEMPLATE),
            $rates,
            $this->boolean(ColumnNames::IS_ACTIVE),
            $this->integer(ColumnNames::SORT_ORDER),
        );
    }

    /**
     * Wiersze cen: token kraju, próg w gramach, cena (tekst kwoty); puste pola — null.
     *
     * @return array<int, array{string|null, int|null, string|null}>
     */
    private function rateRows(): array
    {
        $rows = [];
        $input = $this->input(self::RATES);
        foreach (is_array($input) ? $input : [] as $index => $row) {
            if (! is_int($index) || ! is_array($row)) {
                continue;
            }
            $country = is_string($row['country'] ?? null) && trim($row['country']) !== '' ? trim($row['country']) : null;
            $weight = $row['max_weight'] ?? null;
            $price = is_string($row['price'] ?? null) && trim($row['price']) !== '' ? trim($row['price']) : null;
            if ($country !== null || $price !== null) {
                $rows[$index] = [$country, is_numeric($weight) ? (int) $weight : null, $price];
            }
        }

        return $rows;
    }

    private function countries(): CountryOptions
    {
        return $this->container->make(CountryOptions::class);
    }
}
