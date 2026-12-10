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

namespace Simplysmart\Shop\Console\Commands;

use Illuminate\Console\Command;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Integrations\Fakturownia\FakturowniaClients;
use Simplysmart\Polygon\Integrations\Fakturownia\FakturowniaFailed;
use Simplysmart\Polygon\Invoicing\InvoicingAccounts;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Payments\PaymentFailed;
use Simplysmart\Shop\Payments\PaymentSettings;
use Simplysmart\Shop\Payments\Tpay\TpayApi;
use Simplysmart\Shop\Shipping\Carriers\ApaczkaClient;
use Simplysmart\Shop\Shipping\Carriers\CarrierFailed;
use Simplysmart\Shop\Shipping\Carriers\InpostClient;
use Simplysmart\Shop\Shipping\Carriers\PolkurierClient;
use Simplysmart\Shop\Shipping\ShippingSettings;
use Throwable;

/**
 * Sprawdzenie integracji sklepu tylko odczytem (docs/testy-integracji.md): Tpay (token OAuth), InPost ShipX
 * (organizacja), Polkurier (kody przewoźników konta), Apaczka (usługi konta) i Fakturownia (konto organizacji sklepu).
 * Pokazuje tryb (sandbox/produkcja) i wynik, nigdy kluczy; integracja bez kluczy jest pomijana. Kod wyjścia 1 —
 * któraś skonfigurowana integracja nie odpowiada.
 */
final class CheckIntegrations extends Command
{
    protected $signature = 'shop:integrations:check {--organization= : token organizacji sklepu (domyślnie SHOP_ORGANIZATION)}';

    protected $description = 'Sprawdza połączenie z Tpay, InPost, Polkurier, Apaczką i Fakturownią (tylko odczyt)';

    private bool $failed = false;

    public function handle(PaymentSettings $payments, ShippingSettings $shipping, InvoicingAccounts $accounts, FakturowniaClients $fakturownia): int
    {
        $this->check('Tpay', $payments->enabled(), $payments->sandbox(), function (): string {
            $this->laravel->make(TpayApi::class)->ping();

            return 'token OAuth wydany';
        });
        $this->check('InPost', $shipping->value('inpost.token') !== '', $shipping->flag('inpost.sandbox'), fn(): string => 'organizacja: ' . $this->laravel->make(InpostClient::class)->ping()
            . ($shipping->geowidgetToken() === null ? ' (brak INPOST_GEOWIDGET_TOKEN — mapa paczkomatów wyłączona)' : ''));
        $this->check('Polkurier', $shipping->value('polkurier.token') !== '', $shipping->flag('polkurier.sandbox'), fn(): string => 'przewoźnicy: ' . implode(', ', $this->laravel->make(PolkurierClient::class)->ping()));
        $this->check('Apaczka', $shipping->value('apaczka.app_id') !== '', false, function (): string {
            $services = $this->laravel->make(ApaczkaClient::class)->ping();

            return 'usługi: ' . implode(', ', array_map(static fn(string $id, string $name): string => "{$id} {$name}", array_keys($services), $services));
        });
        $organization = $this->organization();
        $account = $organization === null ? null : $accounts->of($organization);
        $this->check('Fakturownia', $account !== null, false, static function () use ($fakturownia, $account): string {
            $data = $account === null ? [] : $fakturownia->for($account)->account();

            return 'konto: ' . (is_string($data['prefix'] ?? null) ? $data['prefix'] : ($account->subdomain ?? ''));
        });

        return $this->failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @param \Closure(): string $probe
     */
    private function check(string $name, bool $configured, bool $sandbox, \Closure $probe): void
    {
        if (! $configured) {
            $this->line("{$name}: pominięte — brak kluczy");

            return;
        }
        $mode = $sandbox ? 'sandbox' : 'produkcja';
        try {
            $this->info("{$name} ({$mode}): OK — " . $probe());
        } catch (PaymentFailed|CarrierFailed|FakturowniaFailed $failed) {
            $this->failed = true;
            $this->error("{$name} ({$mode}): błąd — {$failed->getMessage()}");
        } catch (Throwable $failed) {
            $this->failed = true;
            $this->error("{$name} ({$mode}): błąd — " . $failed::class);
        }
    }

    private function organization(): ?Organization
    {
        $token = $this->option('organization');
        $token = is_string($token) && $token !== '' ? $token : config('shop.storefront.organization');
        if (! is_string($token) || $token === '') {
            return null;
        }
        $query = Organization::query();
        $query->where(ColumnNames::TOKEN, $token);

        return $query->first();
    }
}
