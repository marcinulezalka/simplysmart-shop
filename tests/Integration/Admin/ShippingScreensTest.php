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

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Simplysmart\Polygon\Models\Dictionaries\Country;
use Simplysmart\Shop\Enums\ShippingCarrier;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\Shipment;
use Simplysmart\Shop\Models\ShippingMethod;

/**
 * Dostawy w panelu: metody z cenami per kraj i waga (`sales.configure`), nadanie przesyłki z karty zamówienia
 * i etykieta PDF (`orders.manage`), błąd przewoźnika przy formularzu.
 */
class ShippingScreensTest extends AdminTestCase
{
    private Country $poland;

    protected function setUp(): void
    {
        parent::setUp();
        $this->poland = (new Country())->forceFill(['name' => 'Polska', 'alpha_code_2' => 'PL', 'is_default' => true, 'is_active' => true]);
        $this->poland->save();
        config(['polygon.country' => 'PL']);
    }

    public function test_the_manager_configures_methods_with_rates(): void
    {
        $this->signInWithRole('manager');
        $index = route('shop_admin.shipping.methods.index');

        $this->post(route('shop_admin.shipping.methods.store'), [
            'names' => ['pl' => 'Kurier DPD', 'en' => 'DPD courier'], 'carrier' => 'polkurier', 'carrier_service' => 'DPD', 'cod_allowed' => '1',
            'cod_fee' => '5', 'free_from' => '299,99', 'parcel_length' => '30', 'is_active' => '1',
            'rates' => [['country' => $this->poland->token, 'max_weight' => '5000', 'price' => '14,99'], ['country' => $this->poland->token, 'price' => '24,99'], ['country' => '', 'price' => '']],
        ])->assertRedirect($index);
        $this->post(route('shop_admin.shipping.methods.store'), ['names' => ['pl' => 'Zły'], 'carrier' => 'apaczka', 'rates' => [['country' => $this->poland->token]]])
            ->assertSessionHasErrors(['carrier_service', 'rates.0.price']);

        $method = ShippingMethod::query()->with('rates')->sole();
        $this->assertSame([ShippingCarrier::Polkurier, 'DPD', 500, 29999, 'DPD courier'], [$method->carrier, $method->carrier_service, $method->cod_fee, $method->free_from, $method->translatedName('en')]);
        $this->assertEqualsCanonicalizing([[5000, 1499], [null, 2499]], $method->rates->map(static fn($rate): array => [$rate->max_weight, $rate->price])->all());
        $this->get($index)->assertOk()->assertSee('Kurier DPD')->assertSee('darmowa od');
    }

    public function test_sales_ships_an_order_and_downloads_the_label(): void
    {
        Storage::fake('local');
        Mail::fake();
        config(['shop.shipping.sender' => ['name' => 'Sklep', 'street' => 'Magazynowa', 'building' => '5', 'postal_code' => '30-001', 'city' => 'Kraków', 'phone' => '600700800', 'email' => 'sklep@example.com'],
            'shop.shipping.polkurier' => ['login' => '1', 'token' => 't', 'sandbox' => false]]);
        $order = $this->paidOrder();
        $this->signInWithRole('sales');
        $show = route('shop_admin.orders.show', ['order' => $order->token]);

        $failing = true;
        Http::fake(['api.polkurier.pl/*' => static function ($request) use (&$failing) {
            if ($failing) {
                return Http::response(['status' => 'error', 'response' => 'Nieprawidłowy kod pocztowy']);
            }

            return Http::response($request['apimethod'] === 'get_label'
                ? ['status' => 'success', 'response' => ['file' => base64_encode('%PDF-1.4 x')]]
                : ['status' => 'success', 'response' => ['order_number' => '1-1', 'label' => ['T123']]]);
        }]);
        $this->post(route('shop_admin.orders.shipments.store', ['order' => $order->token]), ['weight' => 1500, 'length' => 30, 'width' => 20, 'height' => 10])
            ->assertSessionHasErrors(['shipment' => 'Polkurier: Nieprawidłowy kod pocztowy']);

        $failing = false;
        $this->get($show)->assertOk()->assertSee('Nadaj przesyłkę');
        $this->post(route('shop_admin.orders.shipments.store', ['order' => $order->token]), ['weight' => 1500, 'length' => 30, 'width' => 20, 'height' => 10])
            ->assertRedirect($show);

        $shipment = Shipment::query()->sole();
        $this->get($show)->assertOk()->assertSee('T123');
        $this->get(route('shop_admin.shipments.label', ['shipment' => $shipment->token]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_support_cannot_ship(): void
    {
        $order = $this->paidOrder();
        $this->signInWithRole('support', email: 'pomoc@example.com');

        $this->get(route('shop_admin.orders.show', ['order' => $order->token]))->assertOk()->assertDontSee('Nadaj u przewoźnika');
        $this->post(route('shop_admin.orders.shipments.store', ['order' => $order->token]), ['weight' => 1, 'length' => 1, 'width' => 1, 'height' => 1])->assertForbidden();
        $this->get(route('shop_admin.shipping.methods.index'))->assertForbidden();
    }

    private function paidOrder(): Order
    {
        $method = (new ShippingMethod())->forceFill(['organization_id' => $this->organization->id, 'name' => 'Kurier', 'carrier' => ShippingCarrier::Polkurier, 'carrier_service' => 'DPD']);
        $method->save();
        $address = ['name' => 'Jan Kowalski', 'street' => 'Prosta 1', 'postal_code' => '00-001', 'city' => 'Warszawa', 'country_code' => 'PL', 'country_name' => 'Polska'];
        $order = (new Order())->forceFill([
            'organization_id' => $this->organization->id, 'number' => '2026/000001', 'name' => 'Jan Kowalski', 'email' => 'jan@example.com',
            'subtotal' => 25000, 'total' => 25000, 'shipping_address' => $address, 'billing_address' => $address, 'locale' => 'pl',
            'placed_at' => now(), 'paid_at' => now(), 'shipping_method_id' => $method->id, 'shipping_method_name' => 'Kurier', 'shipping_carrier' => ShippingCarrier::Polkurier,
            'weight' => 1500,
        ]);
        $order->save();

        return $order;
    }
}
