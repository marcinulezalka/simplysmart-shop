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
 * Adres zamówienia jako kopia z chwili złożenia (`shop_orders.shipping_address` / `billing_address`): odbiorca, firma
 * z NIP-em, ulica, kod pocztowy, miasto, kraj (kod ISO i nazwa) i telefon. Późniejsza zmiana książki adresów albo
 * słownika krajów nie zmienia zamówienia.
 */
final readonly class OrderAddress
{
    public function __construct(
        public string $name,
        public ?string $companyName,
        public ?string $taxId,
        public string $street,
        public string $postalCode,
        public string $city,
        public string $countryCode,
        public string $countryName,
        public ?string $phone,
    ) {}

    /**
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $text = static fn(string $key): ?string => isset($data[$key]) && is_string($data[$key]) && $data[$key] !== '' ? $data[$key] : null;

        return new self(
            $text('name') ?? '',
            $text('company_name'),
            $text('tax_id'),
            $text('street') ?? '',
            $text('postal_code') ?? '',
            $text('city') ?? '',
            $text('country_code') ?? '',
            $text('country_name') ?? '',
            $text('phone'),
        );
    }

    /**
     * @return array<string, string|null>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'company_name' => $this->companyName,
            'tax_id' => $this->taxId,
            'street' => $this->street,
            'postal_code' => $this->postalCode,
            'city' => $this->city,
            'country_code' => $this->countryCode,
            'country_name' => $this->countryName,
            'phone' => $this->phone,
        ];
    }
}
