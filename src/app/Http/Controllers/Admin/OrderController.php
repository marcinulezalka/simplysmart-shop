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

namespace Simplysmart\Shop\Http\Controllers\Admin;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Shop\Enums\OrderStatus;
use Simplysmart\Shop\Enums\ShopAdminPermission;
use Simplysmart\Shop\Http\Controllers\Storefront\InvoiceController;
use Simplysmart\Shop\Invoicing\OrderInvoices;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\ShippingMethod;
use Simplysmart\Shop\Orders\OrderStatuses;
use Simplysmart\Shop\Queries\OrderList;
use Simplysmart\Shop\Shipping\Shipments;
use Simplysmart\Shop\Support\AdminContext;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sekcja „Zamówienia” panelu (`orders.view`): lista zamówień organizacji z filtrem stanu i wyszukiwaniem, karta
 * zamówienia z pozycjami, kwotami i adresami, a z `orders.manage` zmiana stanu (dalej według OrderStatus::next())
 * i anulowanie, które oddaje towar do magazynów i zwraca płatność u operatora (Orders\OrderStatuses); faktura
 * (etap 9): wystawienie przyciskiem i PDF faktury oraz korekty.
 */
final readonly class OrderController
{
    public const string INDEX = 'orders.index';

    public const string SHOW = 'orders.show';

    public const string STATUS = 'status';

    public const string SEARCH = 'q';

    public function __construct(
        private AdminContext $context,
        private OrderList $orders,
        private OrderStatuses $statuses,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function index(Request $request): View
    {
        $status = OrderStatus::tryFrom((string) RequestInput::text($request, self::STATUS));
        $search = RequestInput::text($request, self::SEARCH);
        $search = $search === null ? null : Str::limit($search, 100, '');

        return $this->views->make('shop::admin.orders.index', [
            'orders' => $this->orders->page($this->context->organization(), $status, $search),
            'status' => $status,
            'statuses' => OrderStatus::cases(),
            'search' => $search,
        ]);
    }

    public function issueInvoice(string $order, OrderInvoices $invoices): RedirectResponse
    {
        $record = $this->find($order);
        if (! $invoices->canIssue($record)) {
            throw ValidationException::withMessages(['invoice' => text('shop::admin.invoices.cannot_issue')]);
        }
        $invoice = $invoices->issue($record);
        if ($invoice === null) {
            throw ValidationException::withMessages(['invoice' => (string) $record->invoice_error]);
        }

        return $this->back($record, text('shop::admin.invoices.issued', ['number' => $record->number]));
    }

    public function invoice(Request $request, OrderInvoices $invoices, string $order): Response
    {
        return InvoiceController::download($invoices, $this->find($order), $request->boolean(InvoiceController::CORRECTION));
    }

    public function show(string $order, Shipments $shipments, OrderInvoices $invoices): View
    {
        $record = $this->find($order);
        $method = $record->shipping_method_id === null ? null : ShippingMethod::query()->withoutGlobalScopes()->find($record->shipping_method_id);

        return $this->views->make('shop::admin.orders.show', [
            'order' => $record,
            'canManage' => $this->context->can(ShopAdminPermission::OrdersManage),
            'canShip' => $shipments->canShip($record),
            'canInvoice' => $invoices->canIssue($record),
            'correction' => $invoices->correction($record),
            'method' => $method,
        ]);
    }

    /**
     * @throws ValidationException gdy z bieżącego stanu nie można przejść do wybranego
     */
    public function updateStatus(Request $request, string $order): RedirectResponse
    {
        $record = $this->find($order);
        $status = OrderStatus::tryFrom((string) RequestInput::text($request, self::STATUS));
        try {
            $this->statuses->change($record, $status ?? throw new \DomainException());
        } catch (\DomainException) {
            throw ValidationException::withMessages([self::STATUS => text('shop::admin.orders.status_invalid')]);
        }

        return $this->back($record, text('shop::admin.orders.status_changed', ['number' => $record->number, 'status' => $record->status->label()]));
    }

    /**
     * @throws ValidationException gdy zamówienia nie można już anulować
     */
    public function cancel(string $order): RedirectResponse
    {
        $record = $this->find($order);
        try {
            $refunded = $this->statuses->cancel($record);
        } catch (\DomainException) {
            throw ValidationException::withMessages([self::STATUS => text('shop::admin.orders.cancel_invalid')]);
        }

        return $this->back($record, text($refunded ? 'shop::admin.orders.cancelled' : 'shop::admin.orders.cancelled_refund_failed', ['number' => $record->number]));
    }

    private function find(string $token): Order
    {
        return $this->orders->find($this->context->organization(), $token) ?? throw new NotFoundHttpException();
    }

    private function back(Order $order, string $message): RedirectResponse
    {
        return $this->redirect->route($this->context->route(self::SHOW), ['order' => $order->token])->with(StatusMessage::KEY, $message);
    }
}
