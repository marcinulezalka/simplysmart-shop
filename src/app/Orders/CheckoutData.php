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
 * dostawy, adres do faktury (ten sam co dostawy, gdy klient nie podał innego), uwagi i język witryny, a od etapu 8 —
 * kraj dostawy (id słownika), metoda dostawy (token), płatność przy odbiorze i punkt odbioru oraz
 * prośba o fakturę (etap 9).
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
        public ?int $shippingCountryId = null,
        public ?string $shippingMethod = null,
        public bool $cashOnDelivery = false,
        public ?string $shippingPoint = null,
        public bool $invoiceRequested = false,
    ) {}
}
