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
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Simplysmart\Polygon\Mail\ZoneMailable;
use Simplysmart\Shop\Models\Order;

/**
 * Anulowanie nieopłaconego zamówienia po terminie płatności (widok `shop::mail.order-cancelled`). W kolejce, w języku
 * zamówienia.
 */
final class OrderCancelledMail extends ZoneMailable implements ShouldQueue
{
    use SerializesModels;

    public function __construct(
        string $zoneName,
        public Order $order,
    ) {
        parent::__construct($zoneName);
        $this->locale($order->locale);
    }

    protected function template(): string
    {
        return 'order-cancelled';
    }

    protected function subjectKey(): string
    {
        return 'order_cancelled.subject';
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: text_email('shop::order_cancelled.subject', ['number' => $this->order->number]));
    }
}
