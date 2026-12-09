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

use Illuminate\Database\Migrations\Migration;
use Simplysmart\Polygon\Database\ZoneTables;

/**
 * Tabele stref paczki (polygon Database\ZoneTables): konta, wyzwania logowania, sesje i zaufane urządzenia strefy
 * klientów `shop` i strefy panelu `shop_admin`.
 */
return new class extends Migration {
    /** @var list<string> */
    private const array ZONES = ['shop', 'shop_admin'];

    public function up(): void
    {
        foreach (self::ZONES as $zone) {
            app(ZoneTables::class)->create($zone);
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::ZONES) as $zone) {
            app(ZoneTables::class)->drop($zone);
        }
    }
};
