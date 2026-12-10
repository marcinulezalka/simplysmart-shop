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
use Simplysmart\Shop\Payments\InvalidNotification;
use Simplysmart\Shop\Payments\PaymentSettings;

/**
 * Podpis JWS powiadomienia Tpay (nagłówek `X-JWS-Signature`, ładunek odłączony: `nagłówek..podpis`): certyfikat z `x5u`
 * tylko z domeny Tpay (produkcja `https://secure.tpay.com`, sandbox `https://secure.sandbox.tpay.com`), podpisany
 * certyfikatem głównym `<domena>/x509/tpay-jws-root.pem`, a podpis RS256 obejmuje `nagłówek.base64url(treść)`.
 * Certyfikaty są w pamięci podręcznej przez dobę.
 */
final readonly class TpaySignature
{
    public const string HEADER = 'X-JWS-Signature';

    public const string PRODUCTION_PREFIX = 'https://secure.tpay.com';

    public const string SANDBOX_PREFIX = 'https://secure.sandbox.tpay.com';

    public const string ROOT_PATH = '/x509/tpay-jws-root.pem';

    private const int CACHE_SECONDS = 86400;

    public function __construct(
        private Http $http,
        private Cache $cache,
        private PaymentSettings $settings,
    ) {}

    /**
     * @throws InvalidNotification gdy podpis nie pochodzi od Tpay
     */
    public function verify(string $signature, string $body): void
    {
        $parts = explode('.', $signature);
        if (count($parts) !== 3 || $parts[0] === '' || $parts[2] === '') {
            throw new InvalidNotification('Zły format podpisu JWS.');
        }
        $header = json_decode(self::decode($parts[0]), true);
        $x5u = is_array($header) ? ($header['x5u'] ?? null) : null;
        $prefix = $this->settings->sandbox() ? self::SANDBOX_PREFIX : self::PRODUCTION_PREFIX;
        if (! is_array($header) || ($header['alg'] ?? null) !== 'RS256' || ! is_string($x5u) || ! str_starts_with($x5u, $prefix . '/')) {
            throw new InvalidNotification('Podpis JWS spoza Tpay.');
        }
        $certificate = $this->certificate($x5u);
        if (openssl_x509_verify($certificate, $this->certificate($prefix . self::ROOT_PATH)) !== 1) {
            throw new InvalidNotification('Certyfikat podpisu nie pochodzi od Tpay.');
        }
        if (openssl_verify($parts[0] . '.' . self::encode($body), self::decode($parts[2]), $certificate, OPENSSL_ALGO_SHA256) !== 1) {
            throw new InvalidNotification('Zły podpis powiadomienia.');
        }
    }

    public static function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    public static function decode(string $value): string
    {
        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        return $decoded === false ? '' : $decoded;
    }

    /**
     * @throws InvalidNotification gdy certyfikatu nie da się pobrać
     */
    private function certificate(string $url): string
    {
        $key = 'shop.tpay.certificate.' . hash('sha256', $url);
        $cached = $this->cache->get($key);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }
        try {
            $response = $this->http->timeout(10)->get($url);
        } catch (ConnectionException) {
            throw new InvalidNotification('Brak połączenia przy pobieraniu certyfikatu Tpay.');
        }
        $pem = $response->body();
        if (! $response->successful() || ! str_contains($pem, '-----BEGIN CERTIFICATE-----')) {
            throw new InvalidNotification('Nie pobrano certyfikatu Tpay.');
        }
        $this->cache->put($key, $pem, self::CACHE_SECONDS);

        return $pem;
    }
}
