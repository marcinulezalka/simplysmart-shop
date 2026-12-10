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
use Simplysmart\Shop\Invoicing\OrderInvoices;
use Simplysmart\Shop\Payments\OrderPayments;

/**
 * Zmiany stanu zamówienia: przejście dalej według OrderStatus::next() i anulowanie (złożone albo w realizacji) —
 * w jednej transakcji z blokadą zamówienia stan wraca do magazynów (Orders\OrderStock::return), więc podwójne
 * anulowanie nie odda towaru dwa razy; opłacone zamówienie dostaje potem pełny zwrot u operatora
 * (Payments\OrderPayments). cancelUnpaid() anuluje zamówienie po terminie płatności, jeśli pod blokadą nadal jest
 * nieopłacone. Anulowanie zamówienia z fakturą wystawia korektę do zera, a oznaczenie zrealizowanego zamówienia za
 * pobraniem — fakturę, o którą prosił klient (Invoicing\OrderInvoices).
 */
final readonly class OrderStatuses
{
    public function __construct(
        private ConnectionInterface $database,
        private OrderStock $stock,
        private OrderPayments $payments,
        private OrderInvoices $invoices,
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
        if ($status === OrderStatus::Completed && $order->cash_on_delivery) {
            $this->invoices->issueIfRequested($order);
        }
    }

    /**
     * @return bool false — zwrot płatności się nie udał (do ręcznego zwrotu u operatora)
     *
     * @throws \DomainException gdy zamówienia nie można już anulować
     */
    public function cancel(Order $order): bool
    {
        $this->database->transaction(function () use ($order): void {
            $locked = $this->locked($order);
            if (! $locked->status->isCancellable()) {
                throw new \DomainException('Zamówienia nie można już anulować.');
            }
            $this->apply($order, $locked);
        });

        $this->invoices->correct($order, text('shop::invoices.correction_reason', ['number' => $order->number], $order->locale));

        return ! $order->isPaid() || $this->payments->refund($order);
    }

    /**
     * Anuluje zamówienie po terminie płatności, jeśli nadal nie jest opłacone.
     *
     * @return bool true — zamówienie zostało anulowane
     */
    public function cancelUnpaid(Order $order, CarbonImmutable $now): bool
    {
        $cancelled = $this->database->transaction(function () use ($order, $now): bool {
            $locked = $this->locked($order);
            if ($locked->isPaid() || ! $locked->status->isCancellable() || $locked->payment_due_at === null || $locked->payment_due_at->greaterThan($now)) {
                return false;
            }
            $this->apply($order, $locked);

            return true;
        });
        if ($cancelled) {
            $this->invoices->correct($order, text('shop::invoices.correction_reason', ['number' => $order->number], $order->locale));
        }

        return $cancelled;
    }

    private function locked(Order $order): Order
    {
        $query = Order::query();
        $query->whereKey($order->id)->lockForUpdate();

        return $query->firstOrFail();
    }

    private function apply(Order $order, Order $locked): void
    {
        $this->stock->return($locked);
        $locked->forceFill([ColumnNames::STATUS => OrderStatus::Cancelled, Order::CANCELLED_AT => CarbonImmutable::now()])->save();
        $order->setRawAttributes($locked->getAttributes(), true);
    }
}
