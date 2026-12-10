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

use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use Simplysmart\Shop\Cart\ShoppingCart;

/**
 * Usuwa koszyki bez zmian dłużej niż `shop.cart.lifetime_days` dni (domyślnie 30) razem z ich rezerwacjami —
 * harmonogram codziennie (polygon-cron, `schedule:run`).
 */
final class PruneCarts extends Command
{
    public const int DEFAULT_LIFETIME_DAYS = 30;

    protected $signature = 'shop:carts:prune';

    protected $description = 'Usuwa porzucone koszyki sklepu';

    public function handle(ShoppingCart $carts, Repository $config): int
    {
        $this->info('Usunięte koszyki: ' . $carts->prune(max(1, $config->integer('shop.cart.lifetime_days', self::DEFAULT_LIFETIME_DAYS))));

        return self::SUCCESS;
    }
}
