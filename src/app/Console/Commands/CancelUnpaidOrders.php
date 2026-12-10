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

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Contracts\Mail\Mailer;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Shop\Enums\OrderStatus;
use Simplysmart\Shop\Mail\OrderCancelledMail;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Orders\OrderStatuses;
use Simplysmart\Shop\Providers\ShopServiceProvider;

/**
 * Anuluje zamówienia nieopłacone po terminie płatności (`payment_due_at`, `shop.payments.cancel_after_hours`): towar
 * wraca do magazynów, a kupujący dostaje e-mail — harmonogram co 15 minut (polygon-cron, `schedule:run`).
 */
final class CancelUnpaidOrders extends Command
{
    protected $signature = 'shop:orders:cancel-unpaid';

    protected $description = 'Anuluje zamówienia sklepu nieopłacone w terminie';

    public function handle(OrderStatuses $statuses, Mailer $mailer): int
    {
        $now = CarbonImmutable::now();
        $query = Order::query();
        $query->where(ColumnNames::STATUS, OrderStatus::Placed->value)->whereNull(Order::PAID_AT)
            ->whereNotNull(Order::PAYMENT_DUE_AT)->where(Order::PAYMENT_DUE_AT, '<=', $now);
        $cancelled = 0;
        foreach ($query->lazyById() as $order) {
            if ($statuses->cancelUnpaid($order, $now)) {
                $mailer->to($order->email)->queue((new OrderCancelledMail(ShopServiceProvider::ZONE, $order))->forOrganization($order->organization_id));
                $cancelled++;
            }
        }
        $this->info('Anulowane zamówienia: ' . $cancelled);

        return self::SUCCESS;
    }
}
