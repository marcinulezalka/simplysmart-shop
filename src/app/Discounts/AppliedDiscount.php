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

namespace Simplysmart\Shop\Discounts;

use Simplysmart\Shop\Models\DiscountCode;
use Simplysmart\Shop\Support\Money;

/**
 * Wynik kodu rabatowego dla wartości produktów: rabat w groszach i darmowa dostawa, albo powód, dla którego kod teraz
 * nie działa (`problem` — klucz `shop::cart.code_problems.*`; wtedy rabat 0). Kod zostaje w koszyku mimo problemu
 * (np. zadziała po dołożeniu produktów do progu).
 */
final readonly class AppliedDiscount
{
    public const string INACTIVE = 'inactive';

    public const string NOT_STARTED = 'not_started';

    public const string EXPIRED = 'expired';

    public const string MIN_VALUE = 'min_value';

    public function __construct(
        public DiscountCode $code,
        public int $amount,
        public bool $freeShipping,
        public ?string $problem = null,
    ) {}

    public function works(): bool
    {
        return $this->problem === null;
    }

    public function problemMessage(): ?string
    {
        if ($this->problem === null) {
            return null;
        }

        return text('shop::cart.code_problems.' . $this->problem, [
            'code' => $this->code->code,
            'amount' => Money::display($this->code->min_order_value ?? 0),
        ]);
    }
}
