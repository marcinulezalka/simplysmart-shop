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

namespace Simplysmart\Shop\Orders;

use Illuminate\Database\Eloquent\Collection;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Enums\StockMovementType;
use Simplysmart\Shop\Inventory\InsufficientStock;
use Simplysmart\Shop\Inventory\StockMovements;
use Simplysmart\Shop\Inventory\Warehouses;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\StockLevel;
use Simplysmart\Shop\Models\StockMovement;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Models\Warehouse;

/**
 * Stan magazynu przy zamówieniu: sprzedaż zdejmuje sztuki z magazynów sprzedażowych organizacji (domyślny pierwszy,
 * potem kolejność panelu), a brakujące sztuki wariantu sprzedawanego bez stanu idą w minus pierwszego z nich; anulowanie
 * oddaje każdą sprzedaż do tego samego magazynu ruchem zwrotu. Ruchy mają numer zamówienia w `reference`. Wywołujący
 * trzyma transakcję.
 */
final readonly class OrderStock
{
    public function __construct(
        private StockMovements $movements,
        private Warehouses $warehouses,
    ) {}

    /**
     * @throws InsufficientStock gdy magazyny sprzedażowe mają za mało towaru, a wariant nie sprzedaje się bez stanu
     */
    public function sell(Organization $organization, Variant $variant, int $quantity, string $number): void
    {
        $warehouses = $this->sellable($organization);
        $levels = $this->levels($variant, $warehouses);
        $remaining = $quantity;
        foreach ($warehouses as $warehouse) {
            $take = min($remaining, max(0, $levels[$warehouse->id] ?? 0));
            if ($take > 0) {
                $this->movements->record($warehouse, $variant, StockMovementType::Sale, $take, $number);
                $remaining -= $take;
            }
        }
        if ($remaining > 0) {
            $this->movements->record($warehouses->first() ?? $this->warehouses->default($organization), $variant, StockMovementType::Sale, $remaining, $number);
        }
    }

    public function return(Order $order): void
    {
        $query = StockMovement::query();
        $query->with(['warehouse', 'variant']);
        $query->where(Organization::FOREIGN_KEY, $order->organization_id)
            ->where(StockMovement::REFERENCE, $order->number)
            ->where(StockMovement::TYPE, StockMovementType::Sale->value)
            ->orderBy(ColumnNames::ID);
        foreach ($query->get() as $sale) {
            if ($sale->warehouse instanceof Warehouse && $sale->variant instanceof Variant) {
                $this->movements->record($sale->warehouse, $sale->variant, StockMovementType::Cancellation, abs($sale->quantity), $order->number);
            }
        }
    }

    /**
     * @return Collection<int, Warehouse>
     */
    private function sellable(Organization $organization): Collection
    {
        return $this->warehouses->all($organization)->filter(static fn(Warehouse $warehouse): bool => $warehouse->is_sellable && $warehouse->is_active)->values();
    }

    /**
     * @param Collection<int, Warehouse> $warehouses
     * @return array<int, int> id magazynu → sztuki
     */
    private function levels(Variant $variant, Collection $warehouses): array
    {
        $query = StockLevel::query();
        $query->where(Variant::FOREIGN_KEY, $variant->id)->whereIn(Warehouse::FOREIGN_KEY, $warehouses->modelKeys());
        $levels = [];
        foreach ($query->get() as $level) {
            $levels[$level->warehouse_id] = $level->quantity;
        }

        return $levels;
    }
}
