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

namespace Simplysmart\Shop\Customers;

/**
 * Adres z formularza konta klienta: odbiorca, firma z NIP-em (oba albo żadne; NIP jako 10 cyfr), ulica, kod pocztowy,
 * miasto, kraj (id ze słownika), telefon i znaczniki adresu domyślnego.
 */
final readonly class AddressData
{
    public function __construct(
        public string $recipient,
        public ?string $companyName,
        public ?string $taxId,
        public string $street,
        public string $postalCode,
        public string $city,
        public int $countryId,
        public ?string $phone,
        public bool $shippingDefault,
        public bool $billingDefault,
    ) {}
}
