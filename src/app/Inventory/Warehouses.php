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

namespace Simplysmart\Shop\Inventory;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\StockLevel;
use Simplysmart\Shop\Models\Warehouse;

/**
 * Magazyny organizacji: lista, wyszukanie po tokenie, magazyn domyślny (tworzony przy pierwszym użyciu jako „Magazyn
 * główny”, kod `MAIN`; bez oznaczonego domyślnym — pierwszy założony dostaje tę flagę), zapis z jednym domyślnym w organizacji i usunięcie tylko pustego magazynu (bez towaru —
 * ruchy zostają w dzienniku, magazyn znika miękko).
 */
final readonly class Warehouses
{
    public const string DEFAULT_CODE = 'MAIN';

    public function __construct(private ConnectionInterface $database) {}

    /**
     * @return Collection<int, Warehouse>
     */
    public function all(Organization $organization): Collection
    {
        $this->default($organization);
        $query = Warehouse::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id);
        $query->orderByDesc(ColumnNames::IS_DEFAULT)->orderBy(ColumnNames::SORT_ORDER)->orderBy(ColumnNames::NAME);

        return $query->get();
    }

    public function find(Organization $organization, string $token): ?Warehouse
    {
        $query = Warehouse::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(ColumnNames::TOKEN, $token);

        return $query->first();
    }

    public function default(Organization $organization): Warehouse
    {
        $query = Warehouse::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->orderByDesc(ColumnNames::IS_DEFAULT)->orderBy(ColumnNames::ID);
        $warehouse = $query->first();

        if ($warehouse instanceof Warehouse) {
            if (! $warehouse->is_default) {
                $warehouse->forceFill([ColumnNames::IS_DEFAULT => true])->save();
            }

            return $warehouse;
        }

        $warehouse = (new Warehouse())->forceFill([
            Organization::FOREIGN_KEY => $organization->id,
            ColumnNames::NAME => text('shop::admin.warehouses.default_name'),
            Warehouse::CODE => self::DEFAULT_CODE,
            ColumnNames::IS_DEFAULT => true,
        ]);
        $warehouse->save();

        return $warehouse;
    }

    public function save(Warehouse $warehouse, WarehouseData $data): void
    {
        $this->database->transaction(static function () use ($warehouse, $data): void {
            $warehouse->forceFill([
                ColumnNames::NAME => $data->name,
                Warehouse::CODE => $data->code,
                Warehouse::IS_SELLABLE => $data->sellable,
                ColumnNames::IS_DEFAULT => $data->default,
                ColumnNames::SORT_ORDER => $data->sortOrder,
            ])->save();

            if ($data->default) {
                $others = Warehouse::query();
                $others->where(Organization::FOREIGN_KEY, $warehouse->organization_id)->whereKeyNot($warehouse->id)->update([ColumnNames::IS_DEFAULT => false]);
            }
        });
    }

    /**
     * @throws ValidationException gdy magazyn ma towar albo jest domyślny
     */
    public function delete(Warehouse $warehouse): void
    {
        if ($warehouse->is_default) {
            throw ValidationException::withMessages(['warehouse' => text('shop::admin.warehouses.default_locked')]);
        }

        if (StockLevel::query()->where(Warehouse::FOREIGN_KEY, $warehouse->id)->where(StockLevel::QUANTITY, '!=', 0)->exists()) {
            throw ValidationException::withMessages(['warehouse' => text('shop::admin.warehouses.not_empty')]);
        }

        $this->database->transaction(static fn() => $warehouse->delete());
    }
}
