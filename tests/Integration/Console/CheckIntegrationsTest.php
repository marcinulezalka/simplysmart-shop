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

namespace Simplysmart\Shop\Tests\Integration\Console;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Simplysmart\Polygon\Tests\Support\ZonePackageTestCase;

/**
 * `shop:integrations:check`: odczyt z każdej skonfigurowanej integracji (Tpay, InPost, Polkurier, Apaczka), pominięcie
 * integracji bez kluczy, kod wyjścia 1 przy błędzie i żadnego klucza w wyniku.
 */
class CheckIntegrationsTest extends ZonePackageTestCase
{
    use RefreshDatabase;

    protected function zoneName(): string
    {
        return 'shop';
    }

    public function test_configured_integrations_are_probed_without_printing_keys(): void
    {
        config([
            'shop.payments.tpay' => ['client_id' => 'klient-tpay', 'client_secret' => 'sekret-tpay', 'security_code' => 'kod', 'sandbox' => true],
            'shop.shipping.inpost' => ['token' => 'sekret-inpost', 'organization_id' => '77', 'geowidget_token' => null, 'sandbox' => true],
            'shop.shipping.polkurier' => ['login' => '1', 'token' => 'sekret-polkurier', 'sandbox' => false],
            'shop.shipping.apaczka' => ['app_id' => 'app', 'app_secret' => 'sekret-apaczka'],
        ]);
        Http::fake([
            'openapi.sandbox.tpay.com/oauth/auth' => Http::response(['access_token' => 't', 'expires_in' => 7200]),
            'sandbox-api-shipx-pl.easypack24.net/v1/organizations/77' => Http::response(['id' => 77, 'name' => 'Sklep Testowy']),
            'api.polkurier.pl/*' => Http::response(['status' => 'success', 'response' => [['servicecode' => 'DPD'], ['servicecode' => 'INPOST_PACZKOMAT']]]),
            'www.apaczka.pl/api/v2/service_structure/' => Http::response(['status' => 400, 'message' => 'Invalid signature', 'response' => null]),
        ]);

        $this->artisan('shop:integrations:check')
            ->expectsOutputToContain('Tpay (sandbox): OK')
            ->expectsOutputToContain('InPost (sandbox): OK — organizacja: Sklep Testowy (brak INPOST_GEOWIDGET_TOKEN')
            ->expectsOutputToContain('Polkurier (produkcja): OK — przewoźnicy: DPD, INPOST_PACZKOMAT')
            ->expectsOutputToContain('Apaczka (produkcja): błąd — Apaczka: Invalid signature')
            ->expectsOutputToContain('Fakturownia: pominięte — brak kluczy')
            ->doesntExpectOutputToContain('sekret')
            ->assertExitCode(1);
        Http::assertSent(static fn(HttpRequest $request): bool => str_contains($request->url(), 'polkurier') && $request['apimethod'] === 'available_carriers');
    }
}
