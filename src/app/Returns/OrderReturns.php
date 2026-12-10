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

namespace Simplysmart\Shop\Returns;

use Carbon\CarbonImmutable;
use Illuminate\Config\Repository;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Database\ConnectionInterface;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Invoicing\CorrectionLine;
use Simplysmart\Polygon\Invoicing\InvoicingRejected;
use Simplysmart\Polygon\Invoicing\IssueInvoice;
use Simplysmart\Polygon\Models\Invoice;
use Simplysmart\Polygon\Models\InvoiceItem;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Enums\OrderStatus;
use Simplysmart\Shop\Enums\ReturnStatus;
use Simplysmart\Shop\Enums\StockMovementType;
use Simplysmart\Shop\Inventory\StockMovements;
use Simplysmart\Shop\Inventory\Warehouses;
use Simplysmart\Shop\Mail\ReturnUpdatedMail;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\OrderReturn;
use Simplysmart\Shop\Models\OrderReturnItem;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Payments\OrderPayments;
use Simplysmart\Shop\Providers\ShopServiceProvider;

/**
 * Zwroty zamówień: zgłoszenie klienta (zamówienie opłacone albo za pobraniem, nieanulowane, w terminie
 * `shop.returns.days` od złożenia; najwyżej sztuki, których nie objął inny nieodrzucony zwrot; kwoty —
 * Returns\ReturnAmounts), przyjęcie albo odrzucenie, przyjęcie towaru (ruch „zwrot od klienta” do magazynu domyślnego)
 * i zwrot pieniędzy (część płatności w Tpay albo — przy pobraniu — przelew na podane konto, oznaczany ręcznie) z korektą
 * częściową faktury zamówienia. Każda zmiana idzie do klienta e-mailem. Zgłoszenie blokuje zamówienie, a każdy krok —
 * zwrot, więc równoległe żądania nie przekroczą sztuk ani nie wykonają kroku dwa razy.
 */
final readonly class OrderReturns
{
    public const int DEFAULT_DAYS = 30;

    public function __construct(
        private ConnectionInterface $database,
        private Repository $config,
        private StockMovements $movements,
        private Warehouses $warehouses,
        private OrderPayments $payments,
        private IssueInvoice $invoices,
        private Mailer $mailer,
    ) {}

    public function deadline(Order $order): CarbonImmutable
    {
        return $order->placed_at->addDays(max(1, $this->config->integer('shop.returns.days', self::DEFAULT_DAYS)))->endOfDay();
    }

    public function canReturn(Order $order, ?CarbonImmutable $now = null): bool
    {
        return $order->status !== OrderStatus::Cancelled && ($order->isPaid() || $order->cash_on_delivery)
            && ($now ?? CarbonImmutable::now())->lessThanOrEqualTo($this->deadline($order))
            && array_sum($this->returnable($order)) > 0;
    }

    /**
     * Sztuki pozycji zamówienia, które można jeszcze zwrócić: id pozycji → ilość.
     *
     * @return array<int, int>
     */
    public function returnable(Order $order): array
    {
        $order->loadMissing('items');
        $returned = $this->returned($order);
        $left = [];
        foreach ($order->items as $item) {
            $left[$item->id] = max(0, $item->quantity - ($returned[$item->id] ?? 0));
        }

        return $left;
    }

    /**
     * @throws ReturnRejected
     */
    public function create(Order $order, ReturnData $data): OrderReturn
    {
        $return = $this->database->transaction(function () use ($order, $data): OrderReturn {
            $lock = Order::query();
            $lock->whereKey($order->id)->lockForUpdate()->first();

            return $this->insert($order, $data);
        });
        $this->notify($return, $order);

        return $return;
    }

    /**
     * Zapis zwrotu pod blokadą zamówienia (równoległe zgłoszenia nie przekroczą zamówionych sztuk).
     *
     * @throws ReturnRejected
     */
    private function insert(Order $order, ReturnData $data): OrderReturn
    {
        if (! $this->canReturn($order)) {
            throw new ReturnRejected(text('shop::returns.not_returnable'));
        }
        $left = $this->returnable($order);
        $quantities = array_filter($data->quantities, static fn(int $quantity): bool => $quantity > 0);
        if ($quantities === []) {
            throw new ReturnRejected(text('shop::returns.nothing'));
        }
        foreach ($quantities as $itemId => $quantity) {
            if ($quantity > ($left[$itemId] ?? 0)) {
                throw new ReturnRejected(text('shop::returns.too_many'));
            }
        }
        if ($order->cash_on_delivery && ($data->bankAccount === null || $data->bankAccount === '')) {
            throw new ReturnRejected(text('shop::returns.bank_account_required'));
        }
        $amounts = ReturnAmounts::for($order, $this->returned($order), $quantities);

        $count = OrderReturn::query()->where(Order::FOREIGN_KEY, $order->id)->count();
        $return = (new OrderReturn())->forceFill([
            Organization::FOREIGN_KEY => $order->organization_id,
            Order::FOREIGN_KEY => $order->id,
            ColumnNames::NAME => $order->number . '/Z' . ($count + 1),
            OrderReturn::REASON => $data->reason,
            OrderReturn::CUSTOMER_NOTE => $data->note,
            OrderReturn::BANK_ACCOUNT => $order->cash_on_delivery ? $data->bankAccount : null,
            OrderReturn::REFUND_AMOUNT => $amounts['total'],
            OrderReturn::SHIPPING_REFUND => $amounts['shipping'],
            OrderReturn::REQUESTED_AT => CarbonImmutable::now(),
        ]);
        $return->save();
        foreach ($quantities as $itemId => $quantity) {
            (new OrderReturnItem())->forceFill([
                OrderReturn::FOREIGN_KEY => $return->id,
                OrderReturnItem::ORDER_ITEM_ID => $itemId,
                OrderReturnItem::QUANTITY => $quantity,
                OrderReturnItem::REFUND => $amounts['items'][$itemId] ?? 0,
            ])->save();
        }

        return $return;
    }

    /**
     * @throws ReturnRejected
     */
    public function accept(OrderReturn $return): void
    {
        $this->move($return, [ReturnStatus::Requested], ReturnStatus::Accepted);
    }

    /**
     * @throws ReturnRejected
     */
    public function reject(OrderReturn $return, ?string $note): void
    {
        $this->move($return, [ReturnStatus::Requested, ReturnStatus::Accepted], ReturnStatus::Rejected, [OrderReturn::DECISION_NOTE => $note]);
    }

    /**
     * Towar dotarł: sztuki wracają do magazynu domyślnego ruchem „zwrot od klienta”.
     *
     * @throws ReturnRejected
     */
    public function receive(OrderReturn $return): void
    {
        $this->database->transaction(function () use ($return): void {
            $this->move($return, [ReturnStatus::Accepted], ReturnStatus::Received, [OrderReturn::RECEIVED_AT => CarbonImmutable::now()], false);
            $organization = Organization::query()->findOrFail($return->organization_id);
            $warehouse = $this->warehouses->default($organization);
            $return->loadMissing('items.orderItem');
            foreach ($return->items as $item) {
                $variantId = $item->orderItem?->variant_id;
                $variant = $variantId === null ? null : Variant::query()->withoutGlobalScopes()->find($variantId);
                if ($variant instanceof Variant) {
                    $this->movements->record($warehouse, $variant, StockMovementType::CustomerReturn, $item->quantity, $return->name);
                }
            }
        });
        $this->notify($return);
    }

    /**
     * Zwrot pieniędzy: opłacone online — część płatności w Tpay; za pobraniem — przelew na konto klienta (osoba
     * w panelu potwierdza, że go wysłała). Zamówienie z fakturą dostaje korektę częściową.
     *
     * @throws ReturnRejected gdy zwrot nie jest przyjęty albo Tpay odmówił
     */
    public function refund(OrderReturn $return): void
    {
        $order = Order::query()->with('items')->findOrFail($return->order_id);
        $this->database->transaction(function () use ($return, $order): void {
            $locked = $this->locked($return);
            if ($locked->status !== ReturnStatus::Received) {
                throw new ReturnRejected(text('shop::returns.wrong_status'));
            }
            if (! $order->cash_on_delivery && ! $this->payments->refundAmount($order, $locked->refund_amount)) {
                throw new ReturnRejected(text('shop::returns.refund_failed'));
            }
            $locked->forceFill([ColumnNames::STATUS => ReturnStatus::Refunded, OrderReturn::REFUNDED_AT => CarbonImmutable::now()])->save();
            $return->setRawAttributes($locked->getAttributes(), true);
        });
        $this->correct($return, $order);
        $this->notify($return, $order);
    }

    /**
     * Korekta częściowa faktury zamówienia o zwrócone pozycje (pozycje faktury w kolejności Invoicing\InvoiceLines).
     */
    private function correct(OrderReturn $return, Order $order): void
    {
        $invoice = $order->invoice_id === null ? null : Invoice::query()->with('items')->find($order->invoice_id);
        if (! $invoice instanceof Invoice) {
            return;
        }
        $return->loadMissing('items');
        $already = $this->returned($order, $return->id);
        $requested = [];
        foreach ($return->items as $item) {
            $requested[$item->order_item_id] = $item->quantity;
        }
        $items = $invoice->items->sortBy(ColumnNames::SORT_ORDER)->values();
        $lines = [];
        foreach (ReturnAmounts::for($order, $already, $requested)['lines'] as $index => [$quantity, $gross]) {
            $item = $items->get($index);
            if ($item instanceof InvoiceItem) {
                $lines[] = new CorrectionLine($item->id, (string) $quantity, number_format($gross / 100, 2, '.', ''));
            }
        }
        try {
            $correction = $this->invoices->correctPartially($invoice, text('shop::returns.correction_reason', ['number' => $return->name], $order->locale), $lines);
            $return->forceFill([OrderReturn::CORRECTION_INVOICE_ID => $correction->id])->save();
        } catch (InvoicingRejected $rejected) {
            $return->forceFill([OrderReturn::DECISION_NOTE => trim(($return->decision_note ?? '') . ' ' . $rejected->getMessage())])->save();
        }
    }

    /**
     * Sztuki objęte nieodrzuconymi zwrotami: id pozycji zamówienia → ilość (bez zwrotu $except).
     *
     * @return array<int, int>
     */
    private function returned(Order $order, ?int $except = null): array
    {
        $query = OrderReturnItem::query();
        $query->join(OrderReturn::TABLE, OrderReturn::TABLE . '.' . ColumnNames::ID, '=', OrderReturnItem::TABLE . '.' . OrderReturn::FOREIGN_KEY)
            ->where(OrderReturn::TABLE . '.' . Order::FOREIGN_KEY, $order->id)
            ->where(OrderReturn::TABLE . '.' . ColumnNames::STATUS, '!=', ReturnStatus::Rejected->value)
            ->whereNull(OrderReturn::TABLE . '.' . ColumnNames::DELETED_AT);
        if ($except !== null) {
            $query->where(OrderReturn::TABLE . '.' . ColumnNames::ID, '<', $except);
        }
        $returned = [];
        foreach ($query->get([OrderReturnItem::TABLE . '.' . OrderReturnItem::ORDER_ITEM_ID, OrderReturnItem::TABLE . '.' . OrderReturnItem::QUANTITY]) as $item) {
            $returned[$item->order_item_id] = ($returned[$item->order_item_id] ?? 0) + $item->quantity;
        }

        return $returned;
    }

    /**
     * @param list<ReturnStatus> $from
     * @param array<string, mixed> $attributes
     *
     * @throws ReturnRejected
     */
    private function move(OrderReturn $return, array $from, ReturnStatus $to, array $attributes = [], bool $notify = true): void
    {
        $this->database->transaction(function () use ($return, $from, $to, $attributes): void {
            $locked = $this->locked($return);
            if (! in_array($locked->status, $from, true)) {
                throw new ReturnRejected(text('shop::returns.wrong_status'));
            }
            $locked->forceFill([ColumnNames::STATUS => $to, ...$attributes])->save();
            $return->setRawAttributes($locked->getAttributes(), true);
        });
        if ($notify) {
            $this->notify($return);
        }
    }

    /**
     * Zwrot zablokowany do końca transakcji (podwójne kliknięcie nie wykona kroku dwa razy).
     */
    private function locked(OrderReturn $return): OrderReturn
    {
        $query = OrderReturn::query();
        $query->whereKey($return->id)->lockForUpdate();

        return $query->firstOrFail();
    }

    private function notify(OrderReturn $return, ?Order $order = null): void
    {
        $order ??= Order::query()->findOrFail($return->order_id);
        $this->mailer->to($order->email)->queue((new ReturnUpdatedMail(ShopServiceProvider::ZONE, $order, $return))->forOrganization($order->organization_id));
    }
}
