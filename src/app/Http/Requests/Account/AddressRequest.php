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
use Illuminate\Validation\Validator;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Polygon\Models\Dictionaries\Country;
use Simplysmart\Shop\Customers\AddressData;
use Simplysmart\Shop\Customers\CountryOptions;
use Simplysmart\Shop\Models\CustomerAddress;
use Simplysmart\Shop\Support\TaxId;

/**
 * Adres z książki adresów: odbiorca, firma i NIP (oba albo żadne; w Polsce NIP z sumą kontrolną, poza nią numer VAT
 * z liter i cyfr), ulica z numerem, kod pocztowy (format kraju z CountryOptions::POSTAL_PATTERNS), miasto, kraj (token
 * włączonego kraju słownika), telefon i znaczniki adresu domyślnego.
 */
final class AddressRequest extends FormRequest
{
    public const string COUNTRY = 'country';

    private ?Country $country = null;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ColumnNames::NAME => ['required', 'string', 'max:160'],
            CustomerAddress::COMPANY_NAME => ['nullable', 'string', 'max:255', 'required_with:' . CustomerAddress::TAX_ID],
            CustomerAddress::TAX_ID => ['nullable', 'string', 'max:' . CustomerAddress::TAX_ID_MAX_LENGTH, 'required_with:' . CustomerAddress::COMPANY_NAME],
            CustomerAddress::STREET => ['required', 'string', 'max:' . CustomerAddress::STREET_MAX_LENGTH],
            CustomerAddress::POSTAL_CODE => ['required', 'string', 'max:' . CustomerAddress::POSTAL_CODE_MAX_LENGTH],
            CustomerAddress::CITY => ['required', 'string', 'max:' . CustomerAddress::CITY_MAX_LENGTH],
            self::COUNTRY => ['required', 'string', 'max:64'],
            CustomerAddress::PHONE => ['nullable', 'string', 'max:32', 'regex:' . ProfileRequest::PHONE_PATTERN],
            CustomerAddress::IS_SHIPPING_DEFAULT => ['boolean'],
            CustomerAddress::IS_BILLING_DEFAULT => ['boolean'],
        ];
    }

    /**
     * @return list<\Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $country = $this->country();

            if ($country === null) {
                $validator->errors()->add(self::COUNTRY, text('shop::account.addresses.country_missing'));

                return;
            }

            $pattern = CountryOptions::POSTAL_PATTERNS[$country->alpha_code_2] ?? null;
            $postalCode = RequestInput::text($this, CustomerAddress::POSTAL_CODE);

            if ($pattern !== null && $postalCode !== null && preg_match($pattern, $postalCode) !== 1) {
                $validator->errors()->add(CustomerAddress::POSTAL_CODE, text('shop::account.addresses.postal_code_invalid'));
            }

            $taxId = RequestInput::text($this, CustomerAddress::TAX_ID);
            $validTaxId = $country->alpha_code_2 === 'PL' ? TaxId::isValid((string) $taxId) : preg_match('/^[A-Z0-9]{2,20}$/', TaxId::normalize((string) $taxId)) === 1;

            if ($taxId !== null && ! $validTaxId) {
                $validator->errors()->add(CustomerAddress::TAX_ID, text('shop::account.addresses.tax_id_invalid'));
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [self::COUNTRY => text_data('shop::' . CustomerAddress::class, CustomerAddress::COUNTRY_ID)];

        foreach ([ColumnNames::NAME, CustomerAddress::COMPANY_NAME, CustomerAddress::TAX_ID, CustomerAddress::STREET, CustomerAddress::POSTAL_CODE, CustomerAddress::CITY, CustomerAddress::PHONE] as $field) {
            $attributes[$field] = text_data('shop::' . CustomerAddress::class, $field);
        }

        return $attributes;
    }

    /**
     * Wybrany kraj (włączony w słowniku) albo null.
     */
    public function country(): ?Country
    {
        $token = RequestInput::text($this, self::COUNTRY);

        return $this->country ??= $token === null ? null : $this->container->make(CountryOptions::class)->find($token);
    }

    public function toAddressData(): AddressData
    {
        $taxId = RequestInput::text($this, CustomerAddress::TAX_ID);

        return new AddressData(
            RequestInput::required($this, ColumnNames::NAME),
            RequestInput::text($this, CustomerAddress::COMPANY_NAME),
            $taxId === null ? null : TaxId::normalize($taxId),
            RequestInput::required($this, CustomerAddress::STREET),
            RequestInput::required($this, CustomerAddress::POSTAL_CODE),
            RequestInput::required($this, CustomerAddress::CITY),
            $this->country()->id ?? 0,
            RequestInput::text($this, CustomerAddress::PHONE),
            $this->boolean(CustomerAddress::IS_SHIPPING_DEFAULT),
            $this->boolean(CustomerAddress::IS_BILLING_DEFAULT),
        );
    }

    public function authorize(): bool
    {
        return true;
    }
}
