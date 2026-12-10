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

namespace Simplysmart\Shop\Customers;

use Illuminate\Http\Request;
use Illuminate\Validation\Validator;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Polygon\Models\Dictionaries\Country;
use Simplysmart\Shop\Http\Requests\Account\ProfileRequest;
use Simplysmart\Shop\Models\CustomerAddress;
use Simplysmart\Shop\Orders\OrderAddress;
use Simplysmart\Shop\Support\TaxId;

/**
 * Reguły pól adresu wspólne dla książki adresów i zamówienia (pola z przedrostkiem, np. `shipping.`): odbiorca, firma
 * i NIP (oba albo żadne; w Polsce NIP z sumą kontrolną, poza nią numer VAT z liter i cyfr), ulica z numerem, kod
 * pocztowy (format kraju z CountryOptions::POSTAL_PATTERNS), miasto, kraj (token włączonego kraju słownika) i telefon.
 */
final readonly class AddressRules
{
    public const string COUNTRY = 'country';

    public function __construct(private CountryOptions $countries) {}

    /**
     * @param string $condition dodatkowa reguła pól wymaganych (np. `exclude_if:billing_same,1`) — pusta: brak
     * @return array<string, list<string>>
     */
    public function rules(string $prefix = '', string $condition = ''): array
    {
        $extra = $condition === '' ? [] : [$condition];

        return [
            $prefix . ColumnNames::NAME => [...$extra, 'required', 'string', 'max:160'],
            $prefix . CustomerAddress::COMPANY_NAME => [...$extra, 'nullable', 'string', 'max:255', 'required_with:' . $prefix . CustomerAddress::TAX_ID],
            $prefix . CustomerAddress::TAX_ID => [...$extra, 'nullable', 'string', 'max:' . CustomerAddress::TAX_ID_MAX_LENGTH, 'required_with:' . $prefix . CustomerAddress::COMPANY_NAME],
            $prefix . CustomerAddress::STREET => [...$extra, 'required', 'string', 'max:' . CustomerAddress::STREET_MAX_LENGTH],
            $prefix . CustomerAddress::POSTAL_CODE => [...$extra, 'required', 'string', 'max:' . CustomerAddress::POSTAL_CODE_MAX_LENGTH],
            $prefix . CustomerAddress::CITY => [...$extra, 'required', 'string', 'max:' . CustomerAddress::CITY_MAX_LENGTH],
            $prefix . self::COUNTRY => [...$extra, 'required', 'string', 'max:64'],
            $prefix . CustomerAddress::PHONE => [...$extra, 'nullable', 'string', 'max:32', 'regex:' . ProfileRequest::PHONE_PATTERN],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(string $prefix = ''): array
    {
        $attributes = [$prefix . self::COUNTRY => text_data('shop::' . CustomerAddress::class, CustomerAddress::COUNTRY_ID)];
        foreach ([ColumnNames::NAME, CustomerAddress::COMPANY_NAME, CustomerAddress::TAX_ID, CustomerAddress::STREET, CustomerAddress::POSTAL_CODE, CustomerAddress::CITY, CustomerAddress::PHONE] as $field) {
            $attributes[$prefix . $field] = text_data('shop::' . CustomerAddress::class, $field);
        }

        return $attributes;
    }

    /**
     * Sprawdzenia zależne od kraju: kraj włączony, kod pocztowy w formacie kraju, NIP albo numer VAT.
     */
    public function check(Validator $validator, Request $request, string $prefix = ''): void
    {
        $country = $this->country($request, $prefix);
        if ($country === null) {
            $validator->errors()->add($prefix . self::COUNTRY, text('shop::account.addresses.country_missing'));

            return;
        }
        $pattern = CountryOptions::POSTAL_PATTERNS[$country->alpha_code_2] ?? null;
        $postalCode = RequestInput::text($request, $prefix . CustomerAddress::POSTAL_CODE);
        if ($pattern !== null && $postalCode !== null && preg_match($pattern, $postalCode) !== 1) {
            $validator->errors()->add($prefix . CustomerAddress::POSTAL_CODE, text('shop::account.addresses.postal_code_invalid'));
        }
        $taxId = RequestInput::text($request, $prefix . CustomerAddress::TAX_ID);
        $validTaxId = $country->alpha_code_2 === 'PL' ? TaxId::isValid((string) $taxId) : preg_match('/^[A-Z0-9]{2,20}$/', TaxId::normalize((string) $taxId)) === 1;
        if ($taxId !== null && ! $validTaxId) {
            $validator->errors()->add($prefix . CustomerAddress::TAX_ID, text('shop::account.addresses.tax_id_invalid'));
        }
    }

    /**
     * Wybrany kraj (włączony w słowniku) albo null.
     */
    public function country(Request $request, string $prefix = ''): ?Country
    {
        $token = RequestInput::text($request, $prefix . self::COUNTRY);

        return $token === null ? null : $this->countries->find($token);
    }

    /**
     * NIP w zapisie bazy (bez separatorów) albo null.
     */
    public function taxId(Request $request, string $prefix = ''): ?string
    {
        $taxId = RequestInput::text($request, $prefix . CustomerAddress::TAX_ID);

        return $taxId === null ? null : TaxId::normalize($taxId);
    }

    /**
     * Adres zamówienia z pól zwalidowanych rules() i check().
     */
    public function orderAddress(Request $request, string $prefix = ''): OrderAddress
    {
        $country = $this->country($request, $prefix);

        return new OrderAddress(
            RequestInput::required($request, $prefix . ColumnNames::NAME),
            RequestInput::text($request, $prefix . CustomerAddress::COMPANY_NAME),
            $this->taxId($request, $prefix),
            RequestInput::required($request, $prefix . CustomerAddress::STREET),
            RequestInput::required($request, $prefix . CustomerAddress::POSTAL_CODE),
            RequestInput::required($request, $prefix . CustomerAddress::CITY),
            $country->alpha_code_2 ?? '',
            $country?->translatedName() ?? '',
            RequestInput::text($request, $prefix . CustomerAddress::PHONE),
        );
    }
}
