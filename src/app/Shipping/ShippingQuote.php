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

namespace Simplysmart\Shop\Shipping;

use Simplysmart\Shop\Models\ShippingMethod;

/**
 * Cena dostawy metodą dla koszyka: cena z progu wagowego kraju (0 — darmowa dostawa z progu metody albo z kodu
 * rabatowego), dopłata za pobranie (gdy klient je wybrał) i czy dostawa jest darmowa. Kwoty brutto w groszach.
 */
final readonly class ShippingQuote
{
    public function __construct(
        public ShippingMethod $method,
        public int $price,
        public int $codFee,
        public bool $free,
        public bool $cashOnDelivery,
    ) {}

    public function total(): int
    {
        return $this->price + $this->codFee;
    }
}
