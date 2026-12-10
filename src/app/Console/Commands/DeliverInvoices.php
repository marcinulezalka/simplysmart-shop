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
use Simplysmart\Shop\Invoicing\OrderInvoices;

/**
 * Wysyła klientom faktury i korekty zamówień, które Fakturownia już przyjęła (Invoicing\OrderInvoices::deliver()) —
 * harmonogram co 5 minut (polygon-cron, `schedule:run`).
 */
final class DeliverInvoices extends Command
{
    protected $signature = 'shop:invoices:deliver';

    protected $description = 'Wysyła klientom faktury i korekty zamówień sklepu';

    public function handle(OrderInvoices $invoices): int
    {
        $this->info('Wysłane faktury: ' . $invoices->deliver());

        return self::SUCCESS;
    }
}
