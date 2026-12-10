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

namespace Simplysmart\Shop\Orders;

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Shop\Enums\OrderStatus;
use Simplysmart\Shop\Models\Order;

/**
 * Zmiany stanu zamówienia w panelu: przejście dalej według OrderStatus::next() i anulowanie (złożone albo w realizacji)
 * — w jednej transakcji z blokadą zamówienia stan wraca do magazynów (Orders\OrderStock::return), więc podwójne
 * anulowanie nie odda towaru dwa razy.
 */
final readonly class OrderStatuses
{
    public function __construct(
        private ConnectionInterface $database,
        private OrderStock $stock,
    ) {}

    /**
     * @throws \DomainException gdy z bieżącego stanu nie można przejść do $status
     */
    public function change(Order $order, OrderStatus $status): void
    {
        if (! in_array($status, $order->status->next(), true)) {
            throw new \DomainException('Niedozwolona zmiana stanu zamówienia.');
        }
        $order->forceFill([ColumnNames::STATUS => $status])->save();
    }

    /**
     * @throws \DomainException gdy zamówienia nie można już anulować
     */
    public function cancel(Order $order): void
    {
        $this->database->transaction(function () use ($order): void {
            $query = Order::query();
            $query->whereKey($order->id)->lockForUpdate();
            $locked = $query->firstOrFail();
            if (! $locked->status->isCancellable()) {
                throw new \DomainException('Zamówienia nie można już anulować.');
            }
            $this->stock->return($locked);
            $locked->forceFill([ColumnNames::STATUS => OrderStatus::Cancelled, Order::CANCELLED_AT => CarbonImmutable::now()])->save();
            $order->setRawAttributes($locked->getAttributes(), true);
        });
    }
}
