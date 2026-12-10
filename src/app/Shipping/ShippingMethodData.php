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

use Simplysmart\Shop\Enums\ShippingCarrier;

/**
 * Metoda dostawy z formularza panelu: nazwy w językach sklepu (język domyślny pierwszy), przewoźnik i usługa, punkt
 * odbioru, pobranie z dopłatą, darmowa dostawa od kwoty, domyślna paczka (cm, szablon paczkomatu), ceny, widoczność
 * i kolejność. Kwoty w groszach.
 */
final readonly class ShippingMethodData
{
    /**
     * @param non-empty-array<string, string> $names
     * @param list<ShippingRateData> $rates
     */
    public function __construct(
        public array $names,
        public ShippingCarrier $carrier,
        public ?string $carrierService,
        public bool $requiresPoint,
        public bool $codAllowed,
        public int $codFee,
        public ?int $freeFrom,
        public ?int $parcelLength,
        public ?int $parcelWidth,
        public ?int $parcelHeight,
        public ?string $parcelTemplate,
        public array $rates,
        public bool $active,
        public int $sortOrder,
    ) {}
}
