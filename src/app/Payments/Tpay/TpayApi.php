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

namespace Simplysmart\Shop\Payments\Tpay;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Client\Response;
use Simplysmart\Shop\Payments\PaymentFailed;
use Simplysmart\Shop\Payments\PaymentSettings;

/**
 * Klient Tpay OpenAPI (produkcja `https://api.tpay.com`, sandbox `https://openapi.sandbox.tpay.com`): token OAuth
 * (`POST /oauth/auth` z `client_id` i `client_secret`, w pamięci podręcznej do wygaśnięcia) i żądania JSON z nagłówkiem
 * `Authorization: Bearer`. Odmowa albo brak odpowiedzi to PaymentFailed z samym kodem HTTP — klucze nie trafiają do
 * wyjątków ani logów. Odrzucony token (401) jest raz pobierany na nowo.
 */
final readonly class TpayApi
{
    public const string PRODUCTION_URL = 'https://api.tpay.com';

    public const string SANDBOX_URL = 'https://openapi.sandbox.tpay.com';

    private const int TIMEOUT = 20;

    /** Zapas przed wygaśnięciem tokenu w sekundach. */
    private const int TOKEN_MARGIN = 60;

    public function __construct(
        private Http $http,
        private Cache $cache,
        private PaymentSettings $settings,
    ) {}

    /**
     * @param array<string, mixed> $body
     * @return array<array-key, mixed>
     *
     * @throws PaymentFailed
     */
    public function post(string $path, array $body): array
    {
        $response = $this->send($path, $body, $this->token());
        if ($response->status() === 401) {
            $this->cache->forget($this->tokenKey());
            $response = $this->send($path, $body, $this->token());
        }
        if (! $response->successful()) {
            throw new PaymentFailed("Tpay odrzucił żądanie {$path} (HTTP {$response->status()}).");
        }
        $data = $response->json();

        return is_array($data) ? $data : [];
    }

    /**
     * Sprawdzenie dostępu (komenda `shop:integrations:check`): pobiera nowy token OAuth.
     *
     * @throws PaymentFailed
     */
    public function ping(): void
    {
        $this->cache->forget($this->tokenKey());
        $this->token();
    }

    private function token(): string
    {
        $cached = $this->cache->get($this->tokenKey());
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }
        try {
            $response = $this->http->baseUrl($this->baseUrl())->timeout(self::TIMEOUT)->acceptJson()->asJson()
                ->post('/oauth/auth', ['client_id' => $this->settings->clientId(), 'client_secret' => $this->settings->clientSecret()]);
        } catch (ConnectionException) {
            throw new PaymentFailed('Brak połączenia z Tpay (token).');
        }
        $token = $response->json('access_token');
        if (! $response->successful() || ! is_string($token) || $token === '') {
            throw new PaymentFailed("Tpay nie wydał tokenu (HTTP {$response->status()}).");
        }
        $expires = $response->json('expires_in');
        $this->cache->put($this->tokenKey(), $token, max(self::TOKEN_MARGIN, (is_numeric($expires) ? (int) $expires : 0) - self::TOKEN_MARGIN));

        return $token;
    }

    /**
     * @param array<string, mixed> $body
     *
     * @throws PaymentFailed
     */
    private function send(string $path, array $body, string $token): Response
    {
        try {
            return $this->http->baseUrl($this->baseUrl())->timeout(self::TIMEOUT)->acceptJson()->asJson()->withToken($token)->post($path, $body);
        } catch (ConnectionException) {
            throw new PaymentFailed("Brak połączenia z Tpay ({$path}).");
        }
    }

    private function baseUrl(): string
    {
        return $this->settings->sandbox() ? self::SANDBOX_URL : self::PRODUCTION_URL;
    }

    private function tokenKey(): string
    {
        return 'shop.tpay.token.' . hash('sha256', $this->baseUrl() . '|' . $this->settings->clientId());
    }
}
