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

namespace Simplysmart\Shop\Payments;

use Illuminate\Config\Repository;

/**
 * Config płatności `shop.payments` z typami: dane dostępowe Tpay (z pliku `.env.payments`), tryb sandbox i czas na
 * zapłatę. Płatności online działają tylko z kompletem kluczy.
 */
final readonly class PaymentSettings
{
    public const int DEFAULT_CANCEL_AFTER_HOURS = 24;

    public function __construct(private Repository $config) {}

    public function enabled(): bool
    {
        return $this->clientId() !== '' && $this->clientSecret() !== '' && $this->securityCode() !== '';
    }

    public function clientId(): string
    {
        return $this->string('client_id');
    }

    public function clientSecret(): string
    {
        return $this->string('client_secret');
    }

    /** Kod bezpieczeństwa powiadomień Tpay (suma md5 powiadomienia). */
    public function securityCode(): string
    {
        return $this->string('security_code');
    }

    public function sandbox(): bool
    {
        return $this->config->boolean('shop.payments.tpay.sandbox', false);
    }

    public function cancelAfterHours(): int
    {
        return max(1, $this->config->integer('shop.payments.cancel_after_hours', self::DEFAULT_CANCEL_AFTER_HOURS));
    }

    private function string(string $key): string
    {
        $value = $this->config->get('shop.payments.tpay.' . $key);

        return is_string($value) ? trim($value) : '';
    }
}
