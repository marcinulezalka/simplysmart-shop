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

namespace Simplysmart\Shop\Shipping\Carriers;

use Simplysmart\Shop\Models\Order;

/**
 * Odbiorca przesyłki z zamówienia (adres dostawy): imię i nazwisko rozdzielone na ostatniej spacji, firma, ulica
 * i numer budynku z lokalem rozdzielone z „ulica 12/3”, kod, miasto, kraj (ISO), e-mail i telefon (same cyfry, bez
 * kierunkowego 48 dla numerów polskich), punkt odbioru.
 */
final readonly class Recipient
{
    public function __construct(
        public string $firstName,
        public string $lastName,
        public ?string $company,
        public string $street,
        public string $building,
        public ?string $flat,
        public string $postalCode,
        public string $city,
        public string $countryCode,
        public string $email,
        public string $phone,
        public ?string $point,
    ) {}

    public static function of(Order $order): self
    {
        $address = $order->shippingAddress();
        $name = trim($address->name);
        $space = mb_strrpos($name, ' ');
        [$street, $building, $flat] = self::street($address->street);
        $phone = preg_replace('/\D+/', '', $address->phone ?? $order->phone ?? '') ?? '';
        if (strlen($phone) === 11 && str_starts_with($phone, '48')) {
            $phone = substr($phone, 2);
        }

        return new self(
            $space === false ? $name : mb_substr($name, 0, $space),
            $space === false ? $name : mb_substr($name, $space + 1),
            $address->companyName,
            $street,
            $building,
            $flat,
            $address->postalCode,
            $address->city,
            $address->countryCode,
            $order->email,
            $phone,
            $order->shipping_point,
        );
    }

    public function fullName(): string
    {
        return $this->firstName === $this->lastName ? $this->firstName : $this->firstName . ' ' . $this->lastName;
    }

    /**
     * @return array{string, string, string|null} ulica, numer budynku, lokal
     */
    public static function street(string $line): array
    {
        if (preg_match('~^(.*?)\s+(\d+[A-Za-z]?)(?:\s*/\s*(\w+))?$~u', trim($line), $match) === 1) {
            return [$match[1], $match[2], ($match[3] ?? '') === '' ? null : $match[3]];
        }

        return [trim($line), '', null];
    }
}
