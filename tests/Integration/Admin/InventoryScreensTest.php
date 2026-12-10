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

namespace Simplysmart\Shop\Tests\Integration\Admin;

use Simplysmart\Shop\Inventory\Warehouses;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Models\StockLevel;
use Simplysmart\Shop\Models\StockMovement;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Models\Warehouse;

/**
 * Sekcje „Stany” i „Magazyny” panelu: ruchy i przesunięcia z formularzy (za mało towaru — błąd ilości), magazyny
 * w organizacji, uprawnienia magazynu i flaga sprzedaży bez stanu w formularzu wariantu.
 */
class InventoryScreensTest extends AdminTestCase
{
    private Variant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        $rate = (new \Simplysmart\Polygon\Models\Dictionaries\TaxRate())->forceFill(['name' => '23%', 'type' => 'standard', 'rate' => 23, 'valid_from' => '2011-01-01']);
        $rate->save();
        $product = (new Product())->forceFill(['name' => 'Kurtka', 'organization_id' => $this->organization->id, 'tax_rate_id' => $rate->id]);
        $product->save();
        $this->variant = (new Variant())->forceFill(['name' => 'M', 'sku' => 'KUR-M', 'product_id' => $product->id, 'organization_id' => $this->organization->id]);
        $this->variant->save();
    }

    public function test_the_warehouse_role_records_movements_and_transfers(): void
    {
        $this->signInWithRole('warehouse');
        $main = $this->app->make(Warehouses::class)->default($this->organization);
        $this->post(route('shop_admin.inventory.warehouses.store'), ['name' => 'Sklep stacjonarny', 'code' => 'pos-1', 'is_sellable' => '1'])->assertSessionHasNoErrors();
        $store = Warehouse::query()->where('code', 'POS-1')->sole();
        $show = route('shop_admin.inventory.stock.show', ['variant' => $this->variant->token]);

        $this->post(route('shop_admin.inventory.stock.movements.store', ['variant' => $this->variant->token]), ['type' => 'receipt', 'warehouse' => $main->token, 'quantity' => 12, 'reference' => 'PZ/1'])
            ->assertRedirect($show);
        $this->post(route('shop_admin.inventory.stock.movements.store', ['variant' => $this->variant->token]), ['type' => 'issue', 'warehouse' => $store->token, 'quantity' => 1])
            ->assertSessionHasErrors('quantity');
        $this->post(route('shop_admin.inventory.stock.transfers.store', ['variant' => $this->variant->token]), ['from' => $main->token, 'to' => $store->token, 'quantity' => 5])
            ->assertSessionHasNoErrors();
        $this->post(route('shop_admin.inventory.stock.transfers.store', ['variant' => $this->variant->token]), ['from' => $main->token, 'to' => $main->token, 'quantity' => 1])
            ->assertSessionHasErrors('to');

        $this->assertSame([7, 5], [StockLevel::query()->where('warehouse_id', $main->id)->value('quantity'), StockLevel::query()->where('warehouse_id', $store->id)->value('quantity')]);
        $this->assertSame(3, StockMovement::query()->count());
        $this->get($show)->assertOk()->assertSee('PZ/1')->assertSee('Przesunięcie — przyjęcie');
        $this->get(route('shop_admin.inventory.stock.index', ['q' => 'KUR']))->assertOk()->assertSee('KUR-M')->assertSee('POS-1');
    }

    public function test_support_reads_stock_but_cannot_move_it_and_content_has_no_access(): void
    {
        $this->signInWithRole('support', email: 'pomoc@example.com');

        $this->get(route('shop_admin.inventory.stock.show', ['variant' => $this->variant->token]))->assertOk()
            ->assertDontSee('action="' . route('shop_admin.inventory.stock.movements.store', ['variant' => $this->variant->token]) . '"', false);
        $this->post(route('shop_admin.inventory.warehouses.store'), ['name' => 'X', 'code' => 'X'])->assertForbidden();

        $this->post(route($this->zone()->routeName('auth.logout')));
        $this->signInWithRole('content', email: 'redakcja@example.com');
        $this->get(route('shop_admin.inventory.stock.index'))->assertForbidden();
    }

    public function test_another_organizations_variant_and_warehouse_are_not_found(): void
    {
        $other = $this->organization('Inny sklep');
        $foreign = $this->app->make(Warehouses::class)->default($other);
        $this->signInWithRole('warehouse');

        $this->post(route('shop_admin.inventory.stock.movements.store', ['variant' => $this->variant->token]), ['type' => 'receipt', 'warehouse' => $foreign->token, 'quantity' => 1])
            ->assertSessionHasErrors('warehouse');
        $this->delete(route('shop_admin.inventory.warehouses.destroy', ['warehouse' => $foreign->token]))->assertNotFound();
    }

    public function test_the_variant_form_saves_the_backorder_flag(): void
    {
        $this->signInWithRole('content');

        $this->put(route('shop_admin.catalog.products.variants.update', ['variant' => $this->variant->token]), ['sku' => 'KUR-M', 'price' => '300', 'allow_backorder' => '1', 'is_active' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($this->variant->refresh()->allow_backorder);
    }
}
