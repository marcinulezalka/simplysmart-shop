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

namespace Simplysmart\Shop\Cart;

use Simplysmart\Shop\Discounts\AppliedDiscount;
use Simplysmart\Shop\Models\Cart;

/**
 * Koszyk z kwotami brutto w groszach: pozycje, wartość produktów, wpisany kod (z wynikiem albo powodem, dla którego
 * nie działa), rabat, dostawa (od etapu 8 — dziś 0) i do zapłaty. Pusty koszyk ma $cart null.
 */
final readonly class CartSummary
{
    /**
     * @param list<CartLine> $lines
     */
    public function __construct(
        public ?Cart $cart,
        public array $lines,
        public ?AppliedDiscount $discount,
        public int $shipping = 0,
    ) {}

    public static function empty(): self
    {
        return new self(null, [], null);
    }

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    public function count(): int
    {
        return array_sum(array_map(static fn(CartLine $line): int => $line->quantity, $this->lines));
    }

    /**
     * Waga produktów w gramach (warianty bez wagi liczą się jako 0).
     */
    public function weight(): int
    {
        return array_sum(array_map(static fn(CartLine $line): int => ($line->variant->weight ?? 0) * $line->quantity, $this->lines));
    }

    public function subtotal(): int
    {
        return array_sum(array_map(static fn(CartLine $line): int => $line->total(), $this->lines));
    }

    public function discountTotal(): int
    {
        return $this->discount === null ? 0 : $this->discount->amount;
    }

    public function freeShipping(): bool
    {
        return $this->discount !== null && $this->discount->freeShipping;
    }

    public function total(): int
    {
        return max(0, $this->subtotal() - $this->discountTotal()) + ($this->freeShipping() ? 0 : $this->shipping);
    }
}
