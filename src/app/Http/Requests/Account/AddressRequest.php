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
use Simplysmart\Shop\Customers\AddressRules;
use Simplysmart\Shop\Models\CustomerAddress;

/**
 * Adres z książki adresów: pola i sprawdzenia adresu z Customers\AddressRules oraz znaczniki adresu domyślnego.
 */
final class AddressRequest extends FormRequest
{
    public const string COUNTRY = AddressRules::COUNTRY;

    private ?Country $country = null;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->addressRules()->rules(),
            CustomerAddress::IS_SHIPPING_DEFAULT => ['boolean'],
            CustomerAddress::IS_BILLING_DEFAULT => ['boolean'],
        ];
    }

    /**
     * @return list<\Closure(Validator): void>
     */
    public function after(): array
    {
        return [fn(Validator $validator) => $this->addressRules()->check($validator, $this)];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->addressRules()->attributes();
    }

    /**
     * Wybrany kraj (włączony w słowniku) albo null.
     */
    public function country(): ?Country
    {
        return $this->country ??= $this->addressRules()->country($this);
    }

    public function toAddressData(): AddressData
    {
        return new AddressData(
            RequestInput::required($this, ColumnNames::NAME),
            RequestInput::text($this, CustomerAddress::COMPANY_NAME),
            $this->addressRules()->taxId($this),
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

    private function addressRules(): AddressRules
    {
        return $this->container->make(AddressRules::class);
    }
}
