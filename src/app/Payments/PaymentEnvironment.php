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

namespace Simplysmart\Shop\Payments;

use Dotenv\Dotenv;

/**
 * Osobny plik kluczy płatności i przewoźników (domyślnie `.env.payments` obok `.env`, nazwa w `SHOP_PAYMENTS_ENV`):
 * klucze Tpay, InPost, Polkurier i Apaczki nie stoją w głównym `.env` ani w bazie. Plik jest czytany do tablicy — nie trafia do zmiennych
 * procesu (`getenv`, `$_ENV`), więc inne części aplikacji go nie widzą. Brak pliku — pusta tablica (płatności wyłączone).
 */
final class PaymentEnvironment
{
    public const string DEFAULT_FILE = '.env.payments';

    /**
     * @return array<string, string>
     */
    public static function load(string $directory, string $file = self::DEFAULT_FILE): array
    {
        if ($file === '' || str_contains($file, '/') || ! is_file($directory . DIRECTORY_SEPARATOR . $file)) {
            return [];
        }
        $values = [];
        foreach (Dotenv::createArrayBacked($directory, $file)->safeLoad() as $key => $value) {
            if (is_string($value)) {
                $values[$key] = $value;
            }
        }

        return $values;
    }
}
