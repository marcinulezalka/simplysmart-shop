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

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Enums\OrderStatus;
use Simplysmart\Shop\Enums\PaymentStatus;
use Simplysmart\Shop\Invoicing\OrderInvoices;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\Payment;

/**
 * Płatności zamówień u operatora (Payments\PaymentGateway): rozpoczęcie płatności (każda próba to nowy Models\Payment;
 * zamówienie za 0 zł jest od razu opłacone), zapis powiadomienia (pod blokadą płatności, kwota musi się zgadzać,
 * powtórzone powiadomienie niczego nie zmienia; płatność za zamówienie już anulowane jest od razu zwracana) i pełny
 * zwrot opłaconych płatności (odmowa operatora — stan „zwrot nieudany” do ręcznego zwrotu). Opłacone zamówienie z prośbą
 * o fakturę dostaje fakturę (Invoicing\OrderInvoices, etap 9).
 */
final readonly class OrderPayments
{
    public function __construct(
        private PaymentGateway $gateway,
        private PaymentSettings $settings,
        private ConnectionInterface $database,
        private OrderInvoices $invoices,
    ) {}

    /**
     * Zamówienie można (jeszcze) opłacić online: płatności działają, zamówienie nie jest opłacone ani anulowane,
     * a termin płatności nie minął.
     */
    public function payable(Order $order, ?CarbonImmutable $now = null): bool
    {
        return $this->settings->enabled() && ! $order->isPaid()
            && $order->status !== OrderStatus::Cancelled
            && $order->payment_due_at !== null && $order->payment_due_at->greaterThan($now ?? CarbonImmutable::now());
    }

    /**
     * Nowa płatność zamówienia i adres strony operatora; null — zamówienie za 0 zł, opłacone bez operatora.
     *
     * @throws PaymentFailed gdy operator nie utworzył transakcji
     */
    public function start(Order $order, PaymentUrls $urls): ?string
    {
        if ($order->total === 0) {
            $this->markOrderPaid($order, CarbonImmutable::now());
            $this->invoices->issueIfRequested($order);

            return null;
        }
        $payment = (new Payment())->forceFill([
            Organization::FOREIGN_KEY => $order->organization_id,
            Order::FOREIGN_KEY => $order->id,
            ColumnNames::NAME => $order->number,
            Payment::PROVIDER => $this->gateway->name(),
            Payment::AMOUNT => $order->total,
        ]);
        $payment->save();
        try {
            $transaction = $this->gateway->create($payment, $order, $urls);
        } catch (PaymentFailed $exception) {
            $payment->forceFill([ColumnNames::STATUS => PaymentStatus::Failed])->save();

            throw $exception;
        }
        $payment->forceFill([
            Payment::EXTERNAL_ID => $transaction->id,
            Payment::TITLE => $transaction->title,
            Payment::PAYMENT_URL => mb_substr($transaction->paymentUrl, 0, Payment::PAYMENT_URL_MAX_LENGTH),
        ])->save();

        return $transaction->paymentUrl;
    }

    /**
     * @throws InvalidNotification gdy płatności nie ma albo kwota się nie zgadza
     */
    public function record(PaymentNotification $notification): void
    {
        $paidOrder = null;
        $refund = $this->database->transaction(function () use ($notification, &$paidOrder): ?Payment {
            $query = Payment::query();
            $query->where(ColumnNames::TOKEN, $notification->paymentToken)->where(Payment::PROVIDER, $this->gateway->name())->lockForUpdate();
            $payment = $query->first() ?? throw new InvalidNotification('Nieznana płatność.');
            if ($notification->amount !== $payment->amount) {
                throw new InvalidNotification('Kwota powiadomienia nie zgadza się z płatnością.');
            }
            $now = CarbonImmutable::now();
            if ($notification->chargeback) {
                $payment->forceFill([ColumnNames::STATUS => PaymentStatus::Refunded, Payment::REFUNDED_AMOUNT => $payment->amount, Payment::REFUNDED_AT => $now])->save();

                return null;
            }
            if (! $notification->paid || ($payment->status !== PaymentStatus::Pending && $payment->status !== PaymentStatus::Failed)) {
                return null;
            }
            $payment->forceFill([ColumnNames::STATUS => PaymentStatus::Paid, Payment::PAID_AT => $now, Payment::TITLE => $payment->title ?? mb_substr($notification->transactionId, 0, Payment::EXTERNAL_MAX_LENGTH)])->save();
            $order = $this->markOrderPaid(Order::query()->findOrFail($payment->order_id), $now);
            $paidOrder = $order;

            return $order->status === OrderStatus::Cancelled ? $payment : null;
        });
        if ($refund instanceof Payment) {
            $this->refundPayment($refund);
        } elseif ($paidOrder instanceof Order) {
            $this->invoices->issueIfRequested($paidOrder);
        }
    }

    /**
     * Pełny zwrot opłaconych płatności zamówienia.
     *
     * @return bool false — operator odmówił któregoś zwrotu (płatność „zwrot nieudany”)
     */
    public function refund(Order $order): bool
    {
        $query = Payment::query();
        $query->where(Order::FOREIGN_KEY, $order->id)->where(ColumnNames::STATUS, PaymentStatus::Paid->value);
        $refunded = true;
        foreach ($query->get() as $payment) {
            $refunded = $this->refundPayment($payment) && $refunded;
        }

        return $refunded;
    }

    /**
     * Zwrot części zapłaconej kwoty (zwrot towaru): z opłaconych płatności zamówienia, z każdej najwyżej to, czego jeszcze
     * nie zwrócono.
     *
     * @return bool false — operator odmówił albo opłacone płatności nie pokrywają kwoty
     */
    public function refundAmount(Order $order, int $amount): bool
    {
        $query = Payment::query();
        $query->where(Order::FOREIGN_KEY, $order->id)->where(ColumnNames::STATUS, PaymentStatus::Paid->value)->orderBy(ColumnNames::ID);
        $left = $amount;
        foreach ($query->get() as $payment) {
            $part = min($left, $payment->amount - $payment->refunded_amount);
            if ($part > 0) {
                if (! $this->refundPayment($payment, $part)) {
                    return false;
                }
                $left -= $part;
            }
        }

        return $left === 0;
    }

    private function refundPayment(Payment $payment, ?int $amount = null): bool
    {
        $amount ??= $payment->amount - $payment->refunded_amount;
        try {
            $this->gateway->refund($payment, $amount);
        } catch (PaymentFailed) {
            $payment->forceFill([ColumnNames::STATUS => PaymentStatus::RefundFailed])->save();

            return false;
        }
        $refunded = $payment->refunded_amount + $amount;
        $payment->forceFill([
            Payment::REFUNDED_AMOUNT => $refunded,
            ColumnNames::STATUS => $refunded >= $payment->amount ? PaymentStatus::Refunded : PaymentStatus::Paid,
            Payment::REFUNDED_AT => CarbonImmutable::now(),
        ])->save();

        return true;
    }

    private function markOrderPaid(Order $order, CarbonImmutable $now): Order
    {
        $query = Order::query();
        $query->whereKey($order->id)->lockForUpdate();
        $locked = $query->firstOrFail();
        if (! $locked->isPaid()) {
            $locked->forceFill([Order::PAID_AT => $now])->save();
        }
        $order->setRawAttributes($locked->getAttributes(), true);

        return $locked;
    }
}
