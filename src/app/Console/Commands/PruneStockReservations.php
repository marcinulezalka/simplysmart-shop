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

namespace Simplysmart\Shop\Console\Commands;

use Illuminate\Console\Command;
use Simplysmart\Shop\Inventory\Reservations;

/**
 * Usuwa wygasłe rezerwacje stanu (Inventory\Reservations::prune) — harmonogram co 5 minut (polygon-cron, `schedule:run`).
 * Wygasła rezerwacja i tak nie blokuje stanu; komenda tylko sprząta tabelę.
 */
final class PruneStockReservations extends Command
{
    protected $signature = 'shop:reservations:prune';

    protected $description = 'Usuwa wygasłe rezerwacje stanu magazynowego sklepu';

    public function handle(Reservations $reservations): int
    {
        $this->info('Usunięte rezerwacje: ' . $reservations->prune());

        return self::SUCCESS;
    }
}
