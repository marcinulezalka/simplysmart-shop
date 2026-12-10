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

namespace Simplysmart\Shop\Returns;

use Simplysmart\Shop\Enums\ReturnReason;

/**
 * Zgłoszenie zwrotu z formularza klienta: sztuki do zwrotu (id pozycji zamówienia → ilość, zera pominięte), powód,
 * uwagi i konto do zwrotu (zamówienie za pobraniem).
 */
final readonly class ReturnData
{
    /**
     * @param array<int, int> $quantities
     */
    public function __construct(
        public array $quantities,
        public ReturnReason $reason,
        public ?string $note,
        public ?string $bankAccount,
    ) {}
}
