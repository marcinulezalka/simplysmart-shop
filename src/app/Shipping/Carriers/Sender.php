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

use Simplysmart\Shop\Shipping\ShippingSettings;

/**
 * Nadawca przesyłek brokerów (Polkurier, Apaczka) z `shop.shipping.sender` (zmienne `SHOP_SENDER_*`): firma, osoba
 * kontaktowa, ulica, numer budynku, kod, miasto, kraj, telefon i e-mail.
 */
final readonly class Sender
{
    public function __construct(
        public string $name,
        public string $person,
        public string $street,
        public string $building,
        public string $postalCode,
        public string $city,
        public string $countryCode,
        public string $phone,
        public string $email,
    ) {}

    /**
     * @throws CarrierFailed gdy brakuje danych nadawcy
     */
    public static function from(ShippingSettings $settings): self
    {
        $sender = new self(
            $settings->value('sender.name'),
            $settings->value('sender.person'),
            $settings->value('sender.street'),
            $settings->value('sender.building'),
            $settings->value('sender.postal_code'),
            $settings->value('sender.city'),
            $settings->value('sender.country') === '' ? 'PL' : $settings->value('sender.country'),
            $settings->value('sender.phone'),
            $settings->value('sender.email'),
        );
        if ($sender->name === '' || $sender->street === '' || $sender->postalCode === '' || $sender->city === '' || $sender->phone === '' || $sender->email === '') {
            throw new CarrierFailed(text('shop::shipping.no_sender'));
        }

        return $sender;
    }

    public function contact(): string
    {
        return $this->person === '' ? $this->name : $this->person;
    }
}
