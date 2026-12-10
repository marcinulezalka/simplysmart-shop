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

namespace Simplysmart\Shop\Mail;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Simplysmart\Polygon\Mail\ZoneMailable;
use Simplysmart\Shop\Models\Order;

/**
 * Faktura albo faktura korygująca zamówienia z PDF-em w załączniku (widok `shop::mail.order-invoice`). PDF jest
 * w Base64, bo treść zadania kolejki musi być tekstem. W kolejce, w języku zamówienia.
 */
final class OrderInvoiceMail extends ZoneMailable implements ShouldQueue
{
    use SerializesModels;

    public function __construct(
        string $zoneName,
        public Order $order,
        public string $invoiceNumber,
        public string $pdfBase64,
        public bool $correction = false,
    ) {
        parent::__construct($zoneName);
        $this->locale($order->locale);
    }

    protected function template(): string
    {
        return 'order-invoice';
    }

    protected function subjectKey(): string
    {
        return 'order_invoice.subject';
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: text_email($this->correction ? 'shop::order_invoice.correction_subject' : 'shop::order_invoice.subject', ['number' => $this->invoiceNumber, 'order' => $this->order->number]));
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        $pdf = base64_decode($this->pdfBase64, true);

        return $pdf === false ? [] : [Attachment::fromData(static fn(): string => $pdf, str_replace('/', '-', $this->invoiceNumber) . '.pdf')->withMime('application/pdf')];
    }
}
