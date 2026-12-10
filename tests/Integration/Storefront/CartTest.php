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

namespace Simplysmart\Shop\Tests\Integration\Storefront;

use Simplysmart\Shop\Enums\DiscountType;
use Simplysmart\Shop\Enums\ProductStatus;
use Simplysmart\Shop\Http\Controllers\Storefront\CartController;
use Simplysmart\Shop\Models\Cart;
use Simplysmart\Shop\Models\DiscountCode;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Models\StockReservation;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Queries\StockAvailability;
use Simplysmart\Shop\Support\Money;

/**
 * Koszyk witryny: dodanie rezerwuje dostępny stan (bez bufora bezpieczeństwa), zmiana i usunięcie przesuwają
 * rezerwację, wycofany produkt znika przy wizycie, a kody rabatowe liczą procent i kwotę z progiem wartości.
 */
class CartTest extends StorefrontTestCase
{
    public function test_adding_reserves_stock_and_the_header_counts_items(): void
    {
        $variant = $this->variantOf($this->product(['pl' => 'Kurtka'], 25000));

        $this->post(route(CartController::ADD), ['variant' => $variant->token, 'quantity' => 3])->assertRedirect(route(CartController::SHOW));
        $this->post(route(CartController::ADD), ['variant' => $variant->token, 'quantity' => 1])->assertSessionHasNoErrors();

        $cart = Cart::query()->sole();
        $this->assertSame(4, StockReservation::query()->where('holder', $cart->holder())->sole()->quantity);
        $this->assertSame(6, $this->app->make(StockAvailability::class)->available($variant));
        $this->get(route(CartController::SHOW))->assertOk()->assertSee('Kurtka')->assertSee(Money::display(100000))->assertSee('Sztuk w koszyku:');
    }

    public function test_the_cart_refuses_more_than_is_available_after_the_safety_buffer(): void
    {
        config(['shop.inventory.safety_stock' => 2]);
        $variant = $this->variantOf($this->product(['pl' => 'Kurtka'], 25000));

        $this->post(route(CartController::ADD), ['variant' => $variant->token, 'quantity' => 9])->assertSessionHasErrors(['quantity' => 'Dostępnych sztuk: 8.']);

        $variant->forceFill(['safety_stock' => 10])->save();
        $this->post(route(CartController::ADD), ['variant' => $variant->token, 'quantity' => 1])->assertSessionHasErrors(['quantity' => 'Ten produkt jest teraz niedostępny.']);
        $this->assertSame(0, StockReservation::query()->count());
    }

    public function test_changing_and_removing_items_moves_the_reservation(): void
    {
        $variant = $this->variantOf($this->product(['pl' => 'Kurtka'], 25000));
        $this->post(route(CartController::ADD), ['variant' => $variant->token, 'quantity' => 2]);

        $this->put(route(CartController::UPDATE, ['variant' => $variant->token]), ['quantity' => 5])->assertSessionHasNoErrors();
        $this->assertSame(5, StockReservation::query()->sole()->quantity);
        $this->put(route(CartController::UPDATE, ['variant' => $variant->token]), ['quantity' => 11])->assertSessionHasErrors('quantity');
        $this->assertSame(5, StockReservation::query()->sole()->quantity);

        $this->delete(route(CartController::REMOVE, ['variant' => $variant->token]))->assertRedirect(route(CartController::SHOW));
        $this->assertSame(0, StockReservation::query()->count());
        $this->get(route(CartController::SHOW))->assertOk()->assertSee('Koszyk jest pusty.');
    }

    public function test_a_withdrawn_product_leaves_the_cart_on_the_next_visit(): void
    {
        $product = $this->product(['pl' => 'Kurtka'], 25000);
        $this->post(route(CartController::ADD), ['variant' => $this->variantOf($product)->token, 'quantity' => 1]);

        $product->forceFill(['status' => ProductStatus::Archived])->save();

        $this->get(route(CartController::SHOW))->assertOk()->assertSee('poprawiliśmy ilości')->assertSee('Koszyk jest pusty.');
        $this->assertSame(0, StockReservation::query()->count());
    }

    public function test_discount_codes_apply_percent_and_amount_from_the_threshold(): void
    {
        $variant = $this->variantOf($this->product(['pl' => 'Kurtka'], 25000));
        $this->code('LATO10', DiscountType::Percent, 10, 60000);
        $this->code('MINUS50', DiscountType::Amount, 5000);
        $this->post(route(CartController::ADD), ['variant' => $variant->token, 'quantity' => 2]);

        $this->post(route(CartController::CODE), ['code' => 'nie-ma'])->assertSessionHasErrors('code');
        $this->post(route(CartController::CODE), ['code' => ' lato10 '])->assertSessionHasNoErrors();
        $this->get(route(CartController::SHOW))->assertSee('Kod LATO10 działa od 600,00')->assertSee('500,00');

        $this->put(route(CartController::UPDATE, ['variant' => $variant->token]), ['quantity' => 3]);
        $this->get(route(CartController::SHOW))->assertSee('−75,00')->assertSee('675,00');

        $this->post(route(CartController::CODE), ['code' => 'MINUS50']);
        $this->get(route(CartController::SHOW))->assertSee('−50,00')->assertSee('700,00');
    }

    private function variantOf(Product $product): Variant
    {
        return $product->variants()->firstOrFail();
    }

    private function code(string $code, DiscountType $type, int $value, ?int $minimum = null): DiscountCode
    {
        $record = (new DiscountCode())->forceFill(['name' => $code, 'organization_id' => $this->shop->id, 'code' => $code, 'type' => $type, 'value' => $value, 'min_order_value' => $minimum]);
        $record->save();

        return $record;
    }
}
