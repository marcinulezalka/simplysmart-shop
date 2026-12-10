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

namespace Simplysmart\Shop\Tests\Integration\Shipping;

use Illuminate\Support\Facades\Mail;
use Simplysmart\Polygon\Models\Dictionaries\Country;
use Simplysmart\Shop\Enums\ShippingCarrier;
use Simplysmart\Shop\Http\Controllers\Storefront\CartController;
use Simplysmart\Shop\Http\Controllers\Storefront\CheckoutController;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\Payment;
use Simplysmart\Shop\Models\ShippingMethod;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Shipping\ShippingMethodData;
use Simplysmart\Shop\Shipping\ShippingMethodManagement;
use Simplysmart\Shop\Shipping\ShippingRateData;
use Simplysmart\Shop\Tests\Integration\Storefront\StorefrontTestCase;

/**
 * Dostawa w zamówieniu: cena metody z progu wagowego kraju, darmowa dostawa od progu wartości, pobranie z dopłatą bez
 * płatności online, paczkomat wymagany w metodzie z punktem i metoda niedostępna w kraju.
 */
class CheckoutShippingTest extends StorefrontTestCase
{
    private Country $poland;

    private Country $germany;

    private Variant $variant;

    private ShippingMethod $courier;

    private ShippingMethod $locker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->poland = (new Country())->forceFill(['name' => 'Polska', 'alpha_code_2' => 'PL', 'is_default' => true, 'is_active' => true]);
        $this->poland->save();
        $this->germany = (new Country())->forceFill(['name' => 'Niemcy', 'alpha_code_2' => 'DE', 'is_active' => true]);
        $this->germany->save();
        config(['polygon.country' => 'PL']);
        $this->variant = $this->product(['pl' => 'Kurtka'], 25000)->variants()->firstOrFail();
        $this->variant->forceFill(['weight' => 1500])->save();
        $this->courier = $this->method('Kurier', ShippingCarrier::Polkurier, [new ShippingRateData($this->poland->id, 2000, 1500), new ShippingRateData($this->poland->id, null, 2500)], cod: true, freeFrom: 100000);
        $this->locker = $this->method('Paczkomat', ShippingCarrier::InpostLocker, [new ShippingRateData($this->poland->id, null, 1299)], point: true);
        Mail::fake();
    }

    public function test_the_price_follows_the_weight_bracket_and_the_free_threshold(): void
    {
        $this->addToCart(1);
        $this->get(route(CheckoutController::SHOW))->assertOk()->assertSee('Kurier')->assertSee('Paczkomat')->assertSee('15,00');

        $this->post(route(CheckoutController::STORE), $this->form(['shipping_method' => $this->courier->token]))->assertSessionHasNoErrors();
        $order = Order::query()->sole();
        $this->assertSame([1500, 26500, 1500, 'Kurier', ShippingCarrier::Polkurier], [$order->shipping_total, $order->total, $order->weight, $order->shipping_method_name, $order->shipping_carrier]);

        $this->addToCart(4);
        $this->post(route(CheckoutController::STORE), $this->form(['shipping_method' => $this->courier->token]));
        $this->assertSame([0, 100000], [Order::query()->latest('id')->firstOrFail()->shipping_total, Order::query()->latest('id')->firstOrFail()->total]);
    }

    public function test_cash_on_delivery_adds_the_fee_and_skips_online_payment(): void
    {
        config(['shop.payments.tpay' => ['client_id' => 'k', 'client_secret' => 's', 'security_code' => 'c', 'sandbox' => true]]);
        $this->addToCart(1);

        $this->post(route(CheckoutController::STORE), $this->form(['shipping_method' => $this->courier->token, 'cash_on_delivery' => '1']))
            ->assertRedirectContains('/dziekujemy');

        $order = Order::query()->sole();
        $this->assertSame([true, 500, 2000, null], [$order->cash_on_delivery, $order->cod_fee, $order->shipping_total, $order->payment_due_at]);
        $this->assertSame(0, Payment::query()->count());
    }

    public function test_the_locker_needs_a_point_and_cod_needs_a_method_that_allows_it(): void
    {
        $this->addToCart(1);

        $this->post(route(CheckoutController::STORE), $this->form(['shipping_method' => $this->locker->token]))->assertSessionHasErrors('shipping_method');
        $this->post(route(CheckoutController::STORE), $this->form(['shipping_method' => $this->locker->token, 'shipping_point' => 'kra010', 'cash_on_delivery' => '1']))->assertSessionHasErrors('shipping_method');
        $this->post(route(CheckoutController::STORE), $this->form(['shipping_method' => $this->locker->token, 'shipping_point' => 'kra010']))->assertSessionHasNoErrors();

        $this->assertSame(['KRA010', 1299], [Order::query()->sole()->shipping_point, Order::query()->sole()->shipping_total]);
    }

    public function test_a_method_without_a_price_for_the_country_is_refused(): void
    {
        $this->addToCart(1);

        $this->post(route(CheckoutController::STORE), $this->form([
            'shipping_method' => $this->courier->token,
            'shipping' => $this->address(['country' => $this->germany->token, 'postal_code' => '10115']),
        ]))->assertSessionHasErrors('shipping_method');
        $this->post(route(CheckoutController::STORE), $this->form())->assertSessionHasErrors('shipping_method');
        $this->assertSame(0, Order::query()->count());
    }

    private function addToCart(int $quantity): void
    {
        $this->post(route(CartController::ADD), ['variant' => $this->variant->token, 'quantity' => $quantity])->assertSessionHasNoErrors();
    }

    /**
     * @param list<ShippingRateData> $rates
     */
    private function method(string $name, ShippingCarrier $carrier, array $rates, bool $cod = false, ?int $freeFrom = null, bool $point = false): ShippingMethod
    {
        $method = (new ShippingMethod())->forceFill(['organization_id' => $this->shop->id]);
        $this->app->make(ShippingMethodManagement::class)->save($method, new ShippingMethodData(['pl' => $name], $carrier, null, $point, $cod, 500, $freeFrom, null, null, null, null, $rates, true, 0));

        return $method;
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function form(array $overrides = []): array
    {
        return ['email' => 'gosc@example.com', 'phone' => '600100200', 'shipping' => $this->address(), 'billing_same' => '1', 'terms' => '1', ...$overrides];
    }

    /**
     * @param array<string, string> $overrides
     * @return array<string, string>
     */
    private function address(array $overrides = []): array
    {
        return ['name' => 'Jan Kowalski', 'street' => 'Prosta 1/2', 'postal_code' => '00-001', 'city' => 'Warszawa', 'country' => $this->poland->token, ...$overrides];
    }
}
