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

namespace Simplysmart\Shop\Tests\Integration\Inventory;

use Illuminate\Validation\ValidationException;
use Simplysmart\Polygon\Database\History;
use Simplysmart\Shop\Enums\StockMovementType;
use Simplysmart\Shop\Inventory\InsufficientStock;
use Simplysmart\Shop\Inventory\Reservations;
use Simplysmart\Shop\Inventory\StockMovements;
use Simplysmart\Shop\Inventory\Warehouses;
use Simplysmart\Shop\Models\StockMovement;
use Simplysmart\Shop\Models\StockReservation;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Models\Warehouse;
use Simplysmart\Shop\Queries\StockAvailability;
use Simplysmart\Shop\Tests\Integration\Catalog\CatalogTestCase;

/**
 * Magazyn: ruchy zmieniają stan z dziennikiem i blokadą zejścia poniżej zera, dostępność liczy magazyny sprzedażowe
 * minus żywe rezerwacje, rezerwacje posiadacza ustawiają ilość, wygasają i są sprzątane komendą.
 */
class InventoryTest extends CatalogTestCase
{
    private Variant $variant;

    private Warehouse $main;

    protected function setUp(): void
    {
        parent::setUp();

        $this->variant = $this->variant($this->product());
        $this->main = $this->app->make(Warehouses::class)->default($this->organization);
    }

    public function test_movements_change_the_stock_and_keep_a_journal_with_the_balance(): void
    {
        $movements = $this->app->make(StockMovements::class);

        $movements->record($this->main, $this->variant, StockMovementType::Receipt, 10, 'FV/1/2026');
        $movements->record($this->main, $this->variant, StockMovementType::Issue, 3, note: 'Uszkodzone');
        $movements->record($this->main, $this->variant, StockMovementType::Adjustment, 5);

        $this->assertSame([[10, 10], [-3, 7], [-2, 5]], StockMovement::query()->orderBy('id')->get()->map(static fn(StockMovement $movement): array => [$movement->quantity, $movement->balance])->all());
        $this->assertSame(5, $this->app->make(StockAvailability::class)->available($this->variant));
        $this->assertSame(['MAIN', true], [$this->main->code, $this->main->is_default]);

        try {
            $movements->record($this->main, $this->variant, StockMovementType::Issue, 6);
            self::fail('Wydanie ponad stan powinno być odrzucone.');
        } catch (InsufficientStock $exception) {
            $this->assertSame(5, $exception->available);
        }
    }

    public function test_a_transfer_moves_stock_and_only_sellable_warehouses_count_on_the_storefront(): void
    {
        $returns = (new Warehouse())->forceFill(['name' => 'Zwroty', 'code' => 'RET', 'organization_id' => $this->organization->id, 'is_sellable' => false]);
        $returns->save();
        $movements = $this->app->make(StockMovements::class);
        $movements->record($this->main, $this->variant, StockMovementType::Receipt, 8);

        [$out, $in] = $movements->transfer($this->main, $returns, $this->variant, 3);

        $this->assertSame([-3, 3, $out->transfer_key], [$out->quantity, $in->quantity, $in->transfer_key]);
        $this->assertSame(5, $this->app->make(StockAvailability::class)->available($this->variant));
        $this->expectException(InsufficientStock::class);
        $movements->transfer($returns, $this->main, $this->variant, 4);
    }

    public function test_a_sale_of_a_backorder_variant_may_go_below_zero(): void
    {
        $this->variant->forceFill(['allow_backorder' => true])->save();

        $movement = $this->app->make(StockMovements::class)->record($this->main, $this->variant, StockMovementType::Sale, 2);

        $this->assertSame(-2, $movement->balance);
        $this->assertContains('allow_backorder', $this->app->make(History::class)->trackedColumns(Variant::TABLE));
    }

    public function test_reservations_block_available_stock_until_they_expire(): void
    {
        $this->app->make(StockMovements::class)->record($this->main, $this->variant, StockMovementType::Receipt, 3);
        $reservations = $this->app->make(Reservations::class);
        $availability = $this->app->make(StockAvailability::class);

        $reservations->reserve($this->variant, 2, 'koszyk-a');
        $reservations->reserve($this->variant, 3, 'koszyk-a');
        $this->assertSame([0, 3, 1], [$availability->available($this->variant), $availability->available($this->variant, 'koszyk-a'), StockReservation::query()->count()]);

        try {
            $reservations->reserve($this->variant, 1, 'koszyk-b');
            self::fail('Rezerwacja ponad dostępny stan powinna być odrzucona.');
        } catch (InsufficientStock $exception) {
            $this->assertSame(0, $exception->available);
        }

        $this->travel(31)->minutes();
        $this->assertSame(3, $availability->available($this->variant));
        $reservations->reserve($this->variant, 1, 'koszyk-b');
        $this->artisan('shop:reservations:prune')->assertSuccessful();
        $this->assertSame(['koszyk-b'], StockReservation::query()->pluck('holder')->all());

        $reservations->reserve($this->variant, 0, 'koszyk-b');
        $this->assertSame(0, StockReservation::query()->count());
    }

    public function test_a_backorder_variant_can_be_reserved_without_stock(): void
    {
        $this->variant->forceFill(['allow_backorder' => true])->save();

        $this->app->make(Reservations::class)->reserve($this->variant, 5, 'koszyk-a');

        $this->assertTrue($this->app->make(StockAvailability::class)->canBuy($this->variant, 5));
    }

    public function test_only_an_empty_non_default_warehouse_can_be_deleted(): void
    {
        $warehouses = $this->app->make(Warehouses::class);
        $second = (new Warehouse())->forceFill(['name' => 'Sklep', 'code' => 'POS', 'organization_id' => $this->organization->id]);
        $second->save();
        $this->app->make(StockMovements::class)->record($second, $this->variant, StockMovementType::Receipt, 1);

        foreach ([$this->main, $second] as $warehouse) {
            try {
                $warehouses->delete($warehouse);
                self::fail('Usunięcie magazynu domyślnego albo z towarem powinno być odrzucone.');
            } catch (ValidationException) {
                $this->assertNotSoftDeleted($warehouse);
            }
        }

        $this->app->make(StockMovements::class)->record($second, $this->variant, StockMovementType::Issue, 1);
        $warehouses->delete($second);
        $this->assertSoftDeleted($second);
    }
}
