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
 * Transakcja utworzona u operatora: identyfikator (null, gdy operator go nie podał), tytuł i adres strony płatności.
 */
final readonly class GatewayTransaction
{
    public function __construct(
        public ?string $id,
        public ?string $title,
        public string $paymentUrl,
    ) {}
}
