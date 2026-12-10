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

namespace Simplysmart\Shop\Support;

/**
 * NIP (polski numer identyfikacji podatkowej) adresu firmowego: zapis jako 10 cyfr (bez myślników, spacji i prefiksu
 * `PL`) i kontrola sumy kontrolnej (wagi 6, 5, 7, 2, 3, 4, 5, 6, 7; reszta z dzielenia przez 11 to ostatnia cyfra).
 * Bez sprawdzania w rejestrach (GUS, VIES).
 */
final class TaxId
{
    private const array WEIGHTS = [6, 5, 7, 2, 3, 4, 5, 6, 7];

    public static function normalize(string $value): string
    {
        $value = strtoupper(trim($value));

        if (str_starts_with($value, 'PL')) {
            $value = substr($value, 2);
        }

        return (string) preg_replace('/[\s-]/', '', $value);
    }

    public static function isValid(string $value): bool
    {
        $digits = self::normalize($value);

        if (preg_match('/^\d{10}$/', $digits) !== 1) {
            return false;
        }

        $sum = 0;

        foreach (self::WEIGHTS as $index => $weight) {
            $sum += (int) $digits[$index] * $weight;
        }

        return $sum % 11 === (int) $digits[9];
    }
}
