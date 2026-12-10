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

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Collection;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Shop\Models\CustomerAddress;
use Simplysmart\Shop\Models\ShopAccount;

/**
 * Książka adresów klienta: lista (domyślne pierwsze), wyszukanie po tokenie w koncie, zapis i usunięcie. Konto ma
 * najwyżej jeden adres domyślny do dostawy i jeden do faktury; pierwszy adres staje się domyślnym w obu rolach, a po
 * usunięciu domyślnego rolę przejmuje najstarszy pozostały adres.
 */
final readonly class AddressBook
{
    /** Najwięcej adresów na konto. */
    public const int LIMIT = 20;

    public function __construct(private ConnectionInterface $database) {}

    /**
     * @return Collection<int, CustomerAddress>
     */
    public function all(ShopAccount $account): Collection
    {
        $query = CustomerAddress::query();
        $query->where(ShopAccount::FOREIGN_KEY, $account->id)->with('country');
        $query->orderByDesc(CustomerAddress::IS_SHIPPING_DEFAULT)->orderByDesc(CustomerAddress::IS_BILLING_DEFAULT)->orderBy(ColumnNames::ID);

        return $query->get();
    }

    public function find(ShopAccount $account, string $token): ?CustomerAddress
    {
        $query = CustomerAddress::query();
        $query->where(ShopAccount::FOREIGN_KEY, $account->id)->where(ColumnNames::TOKEN, $token);

        return $query->first();
    }

    public function count(ShopAccount $account): int
    {
        return CustomerAddress::query()->where(ShopAccount::FOREIGN_KEY, $account->id)->count();
    }

    public function save(ShopAccount $account, CustomerAddress $address, AddressData $data): void
    {
        $this->database->transaction(function () use ($account, $address, $data): void {
            $first = ! $address->exists && $this->count($account) === 0;
            $address->forceFill([
                ShopAccount::FOREIGN_KEY => $account->id,
                ColumnNames::NAME => $data->recipient,
                CustomerAddress::COMPANY_NAME => $data->companyName,
                CustomerAddress::TAX_ID => $data->taxId,
                CustomerAddress::STREET => $data->street,
                CustomerAddress::POSTAL_CODE => $data->postalCode,
                CustomerAddress::CITY => $data->city,
                CustomerAddress::COUNTRY_ID => $data->countryId,
                CustomerAddress::PHONE => $data->phone,
                CustomerAddress::IS_SHIPPING_DEFAULT => $first || $data->shippingDefault || ($address->exists && $address->is_shipping_default),
                CustomerAddress::IS_BILLING_DEFAULT => $first || $data->billingDefault || ($address->exists && $address->is_billing_default),
            ])->save();

            foreach ([CustomerAddress::IS_SHIPPING_DEFAULT, CustomerAddress::IS_BILLING_DEFAULT] as $flag) {
                if ($address->getAttribute($flag) === true) {
                    $others = CustomerAddress::query();
                    $others->where(ShopAccount::FOREIGN_KEY, $account->id)->whereKeyNot($address->id)->where($flag, true)->update([$flag => false]);
                }
            }
        });
    }

    public function delete(ShopAccount $account, CustomerAddress $address): void
    {
        $this->database->transaction(static function () use ($account, $address): void {
            $roles = array_values(array_filter([CustomerAddress::IS_SHIPPING_DEFAULT, CustomerAddress::IS_BILLING_DEFAULT], static fn(string $flag): bool => $address->getAttribute($flag) === true));
            $address->delete();
            $query = CustomerAddress::query();
            $query->where(ShopAccount::FOREIGN_KEY, $account->id)->orderBy(ColumnNames::ID);
            $next = $query->first();

            if ($next instanceof CustomerAddress && $roles !== []) {
                $next->forceFill(array_fill_keys($roles, true))->save();
            }
        });
    }
}
