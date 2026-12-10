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

/**
 * Zweryfikowane powiadomienie operatora: nasz token płatności, identyfikator transakcji u operatora, kwota w groszach
 * i wynik — opłacona albo obciążenie zwrotne (inne stany nie zmieniają płatności).
 */
final readonly class PaymentNotification
{
    public function __construct(
        public string $paymentToken,
        public string $transactionId,
        public int $amount,
        public bool $paid,
        public bool $chargeback,
    ) {}
}
