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

namespace Simplysmart\Shop\Queries;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\StockLevel;
use Simplysmart\Shop\Models\StockMovement;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Models\Warehouse;

/**
 * Stany magazynowe organizacji dla panelu: strona wariantów (szukanie po SKU, EAN i nazwie roboczej produktu) ze
 * stanami w magazynach, wariant po tokenie i jego ostatnie ruchy — zawsze w granicach organizacji.
 */
final readonly class StockList
{
    public const int PER_PAGE = 50;

    public const int MOVEMENTS = 100;

    /**
     * @return LengthAwarePaginator<int, Variant>
     */
    public function page(Organization $organization, ?string $search = null): LengthAwarePaginator
    {
        $query = Variant::query();
        $query->where(Variant::TABLE . '.' . Organization::FOREIGN_KEY, $organization->id)->whereHas('product')->with('product');

        if ($search !== null) {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(static function (Builder $query) use ($like): void {
                $query->where(Variant::SKU, 'like', $like)->orWhere(Variant::EAN, 'like', $like)
                    ->orWhereHas('product', static fn(Builder $product) => $product->where(ColumnNames::NAME, 'like', $like));
            });
        }

        $query->orderBy(Variant::SKU);

        return $query->paginate(self::PER_PAGE)->withQueryString();
    }

    /**
     * Stany w magazynach: id wariantu → id magazynu → sztuki.
     *
     * @param list<int> $variantIds
     * @return array<int, array<int, int>>
     */
    public function levels(array $variantIds): array
    {
        $levels = [];
        $query = StockLevel::query();
        $query->whereIn(Variant::FOREIGN_KEY, $variantIds);

        foreach ($query->get() as $level) {
            $levels[$level->variant_id][$level->warehouse_id] = $level->quantity;
        }

        return $levels;
    }

    public function findVariant(Organization $organization, string $token): ?Variant
    {
        $query = Variant::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(ColumnNames::TOKEN, $token)->whereHas('product')->with('product');

        return $query->first();
    }

    /**
     * Ostatnie ruchy wariantu od najnowszego, z magazynem (także usuniętym).
     *
     * @return Collection<int, StockMovement>
     */
    public function movements(Variant $variant): Collection
    {
        $query = StockMovement::query();
        $query->where(Variant::FOREIGN_KEY, $variant->id);
        $query->orderByDesc(ColumnNames::ID)->limit(self::MOVEMENTS);
        $movements = $query->get();
        $warehouses = Warehouse::withTrashed()->whereIn(ColumnNames::ID, $movements->pluck(Warehouse::FOREIGN_KEY)->unique()->all())->get()->keyBy(ColumnNames::ID);

        foreach ($movements as $movement) {
            $movement->setRelation('warehouse', $warehouses->get($movement->warehouse_id));
        }

        return $movements;
    }
}
