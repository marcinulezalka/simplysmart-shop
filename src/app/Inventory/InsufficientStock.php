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

namespace Simplysmart\Shop\Inventory;

/**
 * Za mało towaru: wydanie lub przesunięcie większe niż stan magazynu albo rezerwacja większa niż dostępny stan
 * wariantu. Niesie dostępną ilość, żeby wywołujący pokazał ją klientowi lub osobie w panelu.
 */
final class InsufficientStock extends \DomainException
{
    public function __construct(
        public readonly int $requested,
        public readonly int $available,
    ) {
        parent::__construct("Za mało towaru: żądane {$requested}, dostępne {$available}.");
    }
}
