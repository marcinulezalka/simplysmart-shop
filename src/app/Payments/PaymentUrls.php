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
 * Adresy przekazywane operatorowi: powrót klienta po udanej i nieudanej płatności oraz powiadomienie serwer–serwer.
 */
final readonly class PaymentUrls
{
    public function __construct(
        public string $success,
        public string $error,
        public string $notification,
    ) {}
}
