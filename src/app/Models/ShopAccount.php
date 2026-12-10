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

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Shop\Providers\ShopServiceProvider;

/**
 * Konto klienta sklepu (strefa `shop`, tabela `shop_accounts`): logowanie zawsze kodem z e-maila i PIN-em, bez hasła
 * (bez zaufanych urządzeń). `name` — imię i nazwisko, `phone` — telefon kontaktowy, `terms_accepted_at` — akceptacja
 * regulaminu i polityki prywatności przy rejestracji. Adresy: `shop_addresses` (Models\CustomerAddress).
 *
 * @property string|null $phone
 * @property Carbon|null $terms_accepted_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, CustomerAddress> $addresses
 */
final class ShopAccount extends ZoneAccount
{
    public const string TABLE = ShopServiceProvider::ZONE . '_accounts';

    public const string FOREIGN_KEY = 'shop_account_id';

    public const string PHONE = 'phone';

    public const int PHONE_MAX_LENGTH = 32;

    public const string TERMS_ACCEPTED_AT = 'terms_accepted_at';

    protected $table = self::TABLE;

    protected string $guard_name = ShopServiceProvider::ZONE;

    /**
     * @return HasMany<CustomerAddress, $this>
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class, self::FOREIGN_KEY);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::PHONE => 'string',
            self::TERMS_ACCEPTED_AT => 'datetime',
        ];
    }
}
