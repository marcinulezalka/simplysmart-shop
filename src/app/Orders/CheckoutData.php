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

namespace Simplysmart\Shop\Orders;

/**
 * Dane zamówienia z formularza witryny: kupujący (imię i nazwisko), e-mail (zalogowany — e-mail konta), telefon, adres
 * dostawy, adres do faktury (ten sam co dostawy, gdy klient nie podał innego), uwagi i język witryny.
 */
final readonly class CheckoutData
{
    public function __construct(
        public string $name,
        public string $email,
        public ?string $phone,
        public OrderAddress $shipping,
        public OrderAddress $billing,
        public ?string $notes,
        public string $locale,
    ) {}
}
