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

namespace Simplysmart\Shop\Http\Controllers\Account;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Router;
use Simplysmart\Shop\Customers\CurrentCustomer;
use Simplysmart\Polygon\Enums\InvoiceStatus;
use Simplysmart\Shop\Http\Controllers\Storefront\InvoiceController;
use Simplysmart\Shop\Http\Controllers\Storefront\PaymentController;
use Simplysmart\Shop\Invoicing\OrderInvoices;
use Simplysmart\Shop\Payments\OrderPayments;
use Simplysmart\Shop\Queries\OrderList;
use Simplysmart\Shop\Returns\OrderReturns;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Zamówienia w panelu klienta (etap 6): lista zamówień konta (numer, data, stan, kwota) i karta zamówienia z pozycjami,
 * kwotami i adresami oraz przyciskiem płatności,
 * dopóki zamówienie można opłacić (etap 7), i PDF faktury oraz korekty z Fakturowni (etap 9). Zamówienia złożone jako gość (bez konta) tu nie trafiają.
 */
final readonly class OrderController
{
    public const string INDEX = 'shop.orders.index';

    public const string SHOW = 'shop.orders.show';

    public const string INVOICE = 'shop.orders.invoice';

    public function __construct(
        private CurrentCustomer $customer,
        private OrderList $orders,
        private ViewFactory $views,
    ) {}

    public function index(): View
    {
        return $this->views->make('shop::account.orders', ['orders' => $this->orders->forCustomer($this->customer->get())]);
    }

    public function invoice(Request $request, OrderInvoices $invoices, string $order): Response
    {
        $record = $this->orders->findForCustomer($this->customer->get(), $order) ?? throw new NotFoundHttpException();

        return InvoiceController::download($invoices, $record, $request->boolean(InvoiceController::CORRECTION));
    }

    public function show(string $order, OrderPayments $payments, Router $router, UrlGenerator $urls, OrderInvoices $invoices, OrderReturns $returns): View
    {
        $record = $this->orders->findForCustomer($this->customer->get(), $order) ?? throw new NotFoundHttpException();

        return $this->views->make('shop::account.order', [
            'order' => $record,
            'payUrl' => $router->has(PaymentController::PAY) && $payments->payable($record) ? PaymentController::url($urls, $record) : null,
            'invoiceUrl' => $record->invoice?->status === InvoiceStatus::Sent ? route(self::INVOICE, ['order' => $record->token]) : null,
            'returnUrl' => $returns->canReturn($record) ? route(ReturnController::CREATE, ['order' => $record->token]) : null,
            'correctionUrl' => $invoices->correction($record)?->status === InvoiceStatus::Sent ? route(self::INVOICE, ['order' => $record->token, InvoiceController::CORRECTION => 1]) : null,
        ]);
    }
}
