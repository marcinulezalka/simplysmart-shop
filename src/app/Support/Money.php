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
 * Kwoty katalogu w groszach: odczyt z pola formularza („199,99”, „199.9”, „199”) i zapis do pola („199,99”). Wyświetlanie
 * na stronach — `local_money($grosze / 100)` polygonu.
 */
final class Money
{
    /** Kwota pola: do 7 cyfr złotych i najwyżej 2 cyfry groszy, przecinek albo kropka. */
    public const string PATTERN = '/^\d{1,7}([.,]\d{1,2})?$/';

    public const int CENTS = 100;

    /**
     * Grosze z tekstu pola (zwalidowanego PATTERN); pusty — null.
     */
    public static function parse(?string $value): ?int
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        [$whole, $fraction] = array_pad(explode('.', str_replace(',', '.', $value), 2), 2, '');

        return (int) $whole * self::CENTS + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    /**
     * Tekst pola z groszy („199,99”); null — pusty.
     */
    public static function input(?int $cents): string
    {
        return $cents === null ? '' : number_format($cents / self::CENTS, 2, ',', '');
    }

    /**
     * Kwota z groszy do pokazania w walucie sklepu (`local_money` polygonu).
     */
    public static function display(int $cents): string
    {
        return local_money($cents / self::CENTS);
    }
}
