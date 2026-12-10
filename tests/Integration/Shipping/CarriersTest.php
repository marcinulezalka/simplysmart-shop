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

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Tests\Support\ZonePackageTestCase;
use Simplysmart\Shop\Enums\ShipmentStatus;
use Simplysmart\Shop\Enums\ShippingCarrier;
use Simplysmart\Shop\Mail\ShipmentSentMail;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\Shipment;
use Simplysmart\Shop\Models\ShippingMethod;
use Simplysmart\Shop\Shipping\Carriers\ApaczkaClient;
use Simplysmart\Shop\Shipping\Carriers\CarrierFailed;
use Simplysmart\Shop\Shipping\Carriers\Parcel;
use Simplysmart\Shop\Shipping\Shipments;

/**
 * Nadawanie przesyłek przez API przewoźników (odpowiedzi udawane): InPost (paczkomat — numer po potwierdzeniu, etykieta
 * zapisana na dysku), Polkurier (pobranie na konto, punkt, numer od razu) i Apaczka (podpis HMAC żądania), e-mail
 * z numerem raz i zamówienie, którego nie można nadać.
 */
class CarriersTest extends ZonePackageTestCase
{
    use RefreshDatabase;

    private const string PDF = "%PDF-1.4 etykieta";

    private Organization $shop;

    protected function zoneName(): string
    {
        return 'shop';
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->shop = $this->organization('Sklep');
        config(['shop.shipping' => [
            'sender' => ['name' => 'Sklep sp. z o.o.', 'person' => 'Ola', 'street' => 'Magazynowa', 'building' => '5', 'postal_code' => '30-001', 'city' => 'Kraków', 'country' => 'PL', 'phone' => '600700800', 'email' => 'sklep@example.com'],
            'cod_bank_account' => 'PL61109010140000071219812874',
            'inpost' => ['token' => 'inpost-token', 'organization_id' => '77', 'geowidget_token' => null, 'sandbox' => true],
            'polkurier' => ['login' => '48219', 'token' => 'pk-token', 'sandbox' => false],
            'apaczka' => ['app_id' => 'app-1', 'app_secret' => 'tajne'],
            'labels_disk' => 'local',
        ]]);
        Storage::fake('local');
        Mail::fake();
    }

    public function test_inpost_locker_shipment_gets_its_number_and_label_after_confirmation(): void
    {
        Http::fake([
            'sandbox-api-shipx-pl.easypack24.net/v1/organizations/77/shipments' => Http::response(['id' => 1234, 'status' => 'created', 'tracking_number' => null], 201),
            'sandbox-api-shipx-pl.easypack24.net/v1/shipments/1234' => Http::response(['id' => 1234, 'status' => 'confirmed', 'tracking_number' => '6800000000000000000000']),
            'sandbox-api-shipx-pl.easypack24.net/v1/organizations/77/shipments/labels' => Http::response(self::PDF, 200, ['Content-Type' => 'application/pdf']),
        ]);
        $order = $this->order(ShippingCarrier::InpostLocker, cod: true, point: 'KRA010');
        $shipments = $this->app->make(Shipments::class);

        $shipment = $shipments->create($order, new Parcel(1500, 30, 20, 10, 'medium'));
        $this->assertSame([ShipmentStatus::Created, '1234', null], [$shipment->status, $shipment->external_id, $shipment->tracking_number]);
        Mail::assertNothingQueued();
        Http::assertSent(static fn(HttpRequest $request): bool => str_ends_with($request->url(), '/v1/organizations/77/shipments')
            && $request['service'] === 'inpost_locker_standard' && $request['custom_attributes']['target_point'] === 'KRA010'
            && $request['parcels'][0]['template'] === 'medium' && $request['cod']['amount'] === 265 && $request['receiver']['phone'] === '600100200'
            && $request->hasHeader('Authorization', 'Bearer inpost-token'));

        $shipments->refresh($shipment);
        $shipments->refresh($shipment);
        $this->assertSame([ShipmentStatus::Confirmed, '6800000000000000000000'], [$shipment->status, $shipment->tracking_number]);
        Mail::assertQueuedCount(1);
        Mail::assertQueued(ShipmentSentMail::class, static fn(ShipmentSentMail $mail): bool => $mail->hasTo('jan@example.com'));

        $this->assertSame(self::PDF, $shipments->label($shipment));
        $this->assertSame(self::PDF, $shipments->label($shipment));
        Storage::disk('local')->assertExists((string) $shipment->label_path);
        Http::assertSentCount(4);
    }

    public function test_polkurier_sends_cod_to_the_account_and_returns_the_number(): void
    {
        Http::fake([
            'api.polkurier.pl/*' => static fn(HttpRequest $request) => Http::response($request['apimethod'] === 'get_label'
                ? ['status' => 'success', 'response' => ['file' => base64_encode(self::PDF)]]
                : ['status' => 'success', 'response' => ['order_number' => '48219-1', 'label' => ['0000123'], 'url_tracktrace' => 'https://polkurier.pl/t/0000123']]),
        ]);
        $order = $this->order(ShippingCarrier::Polkurier, cod: true, point: 'WAW01M', service: 'INPOST_PACZKOMAT');
        $shipments = $this->app->make(Shipments::class);

        $shipment = $shipments->create($order, new Parcel(1500, 30, 20, 10, null));

        $this->assertSame(['48219-1', '0000123', ShipmentStatus::Confirmed], [$shipment->external_id, $shipment->tracking_number, $shipment->status]);
        Http::assertSent(static fn(HttpRequest $request): bool => $request['apimethod'] === 'create_order'
            && $request['authorization'] === ['login' => '48219', 'token' => 'pk-token'] && $request['data']['courier'] === 'INPOST_PACZKOMAT'
            && $request['data']['COD']['codamount'] === 265 && $request['data']['COD']['codbankaccount'] === 'PL61109010140000071219812874'
            && $request['data']['recipient']['housenumber'] === '1' && $request['data']['recipient']['flatnumber'] === '2'
            && $request['data']['recipient']['point_id'] === 'WAW01M');
        Mail::assertQueued(ShipmentSentMail::class);
        $this->assertSame(self::PDF, $shipments->label($shipment));

        try {
            $shipments->create($order, new Parcel(1500, 30, 20, 10, null));
            $this->fail('Druga przesyłka bez potwierdzenia powinna zostać odrzucona.');
        } catch (CarrierFailed $failed) {
            $this->assertSame(text('shop::shipping.already_shipped'), $failed->getMessage());
        }
        $shipments->create($order, new Parcel(800, 20, 20, 10, null), additional: true);
        $this->assertSame(2, Shipment::query()->count());
        $this->assertCount(2, Http::recorded(static fn(HttpRequest $request): bool => $request['apimethod'] === 'create_order'));
    }

    public function test_apaczka_signs_the_request_and_decodes_the_waybill(): void
    {
        Http::fake([
            'www.apaczka.pl/api/v2/order_send/' => Http::response(['status' => 200, 'message' => '', 'response' => ['order' => ['id' => 467840212, 'waybill_number' => '0000000012345', 'tracking_url' => 'https://apaczka.pl/t/1']]]),
            'www.apaczka.pl/api/v2/waybill/467840212/' => Http::response(['status' => 200, 'message' => '', 'response' => ['waybill' => base64_encode(self::PDF), 'type' => 'pdf']]),
        ]);
        $order = $this->order(ShippingCarrier::Apaczka, service: '65');
        $shipments = $this->app->make(Shipments::class);

        $shipment = $shipments->create($order, new Parcel(1500, 30, 20, 10, null));

        $this->assertSame(['467840212', '0000000012345'], [$shipment->external_id, $shipment->tracking_number]);
        Http::assertSent(static function (HttpRequest $request): bool {
            if (! str_ends_with($request->url(), '/order_send/')) {
                return false;
            }
            $payload = json_decode((string) $request['request'], true);

            return $request['app_id'] === 'app-1' && $request['signature'] === ApaczkaClient::signature('app-1', 'order_send/', (string) $request['request'], (int) $request['expires'], 'tajne')
                && is_array($payload) && $payload['order']['service_id'] === 65 && $payload['order']['address']['receiver']['line1'] === 'Prosta 1/2';
        });
        $this->assertSame(self::PDF, $shipments->label($shipment));
    }

    public function test_an_unpaid_online_order_cannot_be_shipped(): void
    {
        Http::fake();
        $order = $this->order(ShippingCarrier::Polkurier, service: 'DPD');
        $order->forceFill(['paid_at' => null])->save();

        $this->expectException(CarrierFailed::class);
        $this->app->make(Shipments::class)->create($order, new Parcel(1000, 10, 10, 10, null));
    }

    private function order(ShippingCarrier $carrier, bool $cod = false, ?string $point = null, ?string $service = null): Order
    {
        $method = (new ShippingMethod())->forceFill(['organization_id' => $this->shop->id, 'name' => 'Metoda', 'carrier' => $carrier, 'carrier_service' => $service]);
        $method->save();
        $address = ['name' => 'Jan Kowalski', 'street' => 'Prosta 1/2', 'postal_code' => '00-001', 'city' => 'Warszawa', 'country_code' => 'PL', 'country_name' => 'Polska', 'phone' => '+48 600 100 200'];
        $order = (new Order())->forceFill([
            'organization_id' => $this->shop->id, 'number' => '2026/000001', 'name' => 'Jan Kowalski', 'email' => 'jan@example.com',
            'subtotal' => 25000, 'shipping_total' => 1500, 'total' => 26500, 'shipping_address' => $address, 'billing_address' => $address,
            'locale' => 'pl', 'placed_at' => now(), 'paid_at' => $cod ? null : now(), 'shipping_method_id' => $method->id,
            'shipping_method_name' => 'Metoda', 'shipping_carrier' => $carrier, 'shipping_point' => $point, 'cash_on_delivery' => $cod,
        ]);
        $order->save();

        return $order;
    }
}
