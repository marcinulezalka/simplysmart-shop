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

namespace Simplysmart\Shop\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Simplysmart\Polygon\Models\DataModel;
use Simplysmart\Polygon\Models\Dictionaries\Country;

/**
 * Adres z książki adresów klienta (`shop_addresses`): `name` — imię i nazwisko odbiorcy, opcjonalnie firma z NIP-em
 * (adres do faktury firmowej), ulica z numerem, kod pocztowy, miasto, kraj (`locale_countries` polygonu), telefon
 * odbiorcy i znaczniki adresu domyślnego do dostawy i do faktury (po jednym na konto, Customers\AddressBook).
 *
 * @property int $shop_account_id
 * @property string|null $company_name
 * @property string|null $tax_id
 * @property string $street
 * @property string $postal_code
 * @property string $city
 * @property int $country_id
 * @property string|null $phone
 * @property bool $is_shipping_default
 * @property bool $is_billing_default
 * @property-read Country|null $country
 */
final class CustomerAddress extends DataModel
{
    public const string TABLE = 'shop_addresses';

    public const string COMPANY_NAME = 'company_name';

    public const string TAX_ID = 'tax_id';

    public const int TAX_ID_MAX_LENGTH = 20;

    public const string STREET = 'street';

    public const int STREET_MAX_LENGTH = 160;

    public const string POSTAL_CODE = 'postal_code';

    public const int POSTAL_CODE_MAX_LENGTH = 12;

    public const string CITY = 'city';

    public const int CITY_MAX_LENGTH = 100;

    public const string COUNTRY_ID = 'country_id';

    public const string PHONE = 'phone';

    public const string IS_SHIPPING_DEFAULT = 'is_shipping_default';

    public const string IS_BILLING_DEFAULT = 'is_billing_default';

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_active' => true];

    /**
     * @return BelongsTo<Country, $this>
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, self::COUNTRY_ID);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            ShopAccount::FOREIGN_KEY => 'integer',
            self::COMPANY_NAME => 'string',
            self::TAX_ID => 'string',
            self::STREET => 'string',
            self::POSTAL_CODE => 'string',
            self::CITY => 'string',
            self::COUNTRY_ID => 'integer',
            self::PHONE => 'string',
            self::IS_SHIPPING_DEFAULT => 'boolean',
            self::IS_BILLING_DEFAULT => 'boolean',
        ];
    }
}
