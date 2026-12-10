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

namespace Simplysmart\Shop\Shipping;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Collection;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\ShippingMethod;
use Simplysmart\Shop\Models\ShippingRate;

/**
 * Metody dostawy w panelu: lista organizacji z cenami i krajami, wyszukanie po tokenie, zapis metody razem z cenami
 * (ceny są zastępowane listą z formularza) i usunięcie (miękkie — zamówienia mają kopię nazwy metody).
 */
final readonly class ShippingMethodManagement
{
    public function __construct(private ConnectionInterface $database) {}

    /**
     * @return Collection<int, ShippingMethod>
     */
    public function all(Organization $organization): Collection
    {
        $query = ShippingMethod::query();
        $query->with('rates.country');
        $query->where(Organization::FOREIGN_KEY, $organization->id)->orderBy(ColumnNames::SORT_ORDER)->orderBy(ColumnNames::ID);

        return $query->get();
    }

    public function find(Organization $organization, string $token): ?ShippingMethod
    {
        $query = ShippingMethod::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(ColumnNames::TOKEN, $token);

        return $query->first();
    }

    public function save(ShippingMethod $method, ShippingMethodData $data): void
    {
        $this->database->transaction(static function () use ($method, $data): void {
            $method->forceFill([
                ColumnNames::NAME => $data->names[array_key_first($data->names)],
                ColumnNames::JSON_I18N => $data->names,
                ShippingMethod::CARRIER => $data->carrier,
                ShippingMethod::CARRIER_SERVICE => $data->carrierService,
                ShippingMethod::REQUIRES_POINT => $data->requiresPoint,
                ShippingMethod::COD_ALLOWED => $data->codAllowed,
                ShippingMethod::COD_FEE => $data->codAllowed ? $data->codFee : 0,
                ShippingMethod::FREE_FROM => $data->freeFrom,
                ShippingMethod::PARCEL_LENGTH => $data->parcelLength,
                ShippingMethod::PARCEL_WIDTH => $data->parcelWidth,
                ShippingMethod::PARCEL_HEIGHT => $data->parcelHeight,
                ShippingMethod::PARCEL_TEMPLATE => $data->parcelTemplate,
                ColumnNames::IS_ACTIVE => $data->active,
                ColumnNames::SORT_ORDER => $data->sortOrder,
            ])->save();
            $method->rates()->delete();
            foreach ($data->rates as $rate) {
                (new ShippingRate())->forceFill([
                    ShippingMethod::FOREIGN_KEY => $method->id,
                    ShippingRate::COUNTRY_ID => $rate->countryId,
                    ShippingRate::MAX_WEIGHT => $rate->maxWeight,
                    ShippingRate::PRICE => $rate->price,
                ])->save();
            }
        });
    }

    public function delete(ShippingMethod $method): void
    {
        $method->delete();
    }
}
