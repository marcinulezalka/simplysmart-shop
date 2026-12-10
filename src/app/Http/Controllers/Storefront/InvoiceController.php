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

namespace Simplysmart\Shop\Http\Controllers\Storefront;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Simplysmart\Polygon\Integrations\Fakturownia\FakturowniaFailed;
use Simplysmart\Shop\Invoicing\OrderInvoices;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Queries\OrderList;
use Simplysmart\Shop\Storefront\StorefrontContext;
use Simplysmart\Shop\Support\PdfResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Faktura zamówienia pod podpisanym adresem (podziękowanie, dla gościa): PDF faktury albo korekty (`?korekta=1`)
 * z Fakturowni. Niewysłana jeszcze faktura — 404.
 */
final readonly class InvoiceController
{
    public const string DOWNLOAD = 'shop.storefront.invoice';

    public const string CORRECTION = 'korekta';

    public function __invoke(Request $request, StorefrontContext $context, OrderList $orders, OrderInvoices $invoices, string $order): Response
    {
        $record = $orders->find($context->organization(), $order) ?? throw new NotFoundHttpException();

        return self::download($invoices, $record, $request->boolean(self::CORRECTION));
    }

    public static function download(OrderInvoices $invoices, Order $order, bool $correction): Response
    {
        try {
            $pdf = $invoices->pdf($order, $correction);
        } catch (FakturowniaFailed) {
            $pdf = null;
        }
        $invoice = $correction ? $invoices->correction($order) : $order->invoice;
        if ($pdf === null || $invoice === null) {
            throw new NotFoundHttpException();
        }

        return PdfResponse::download($pdf, $invoice->name);
    }
}
