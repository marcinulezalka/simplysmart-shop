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
 * Potwierdzenie złożenia zamówienia (widok `shop::mail.order-placed`): numer, pozycje, kwoty, adresy, a klient
 * z kontem — odnośnik do zamówienia w panelu. W kolejce, w języku zamówienia.
 */
final class OrderPlacedMail extends ZoneMailable implements ShouldQueue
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
        return 'order-placed';
    }

    protected function subjectKey(): string
    {
        return 'order_placed.subject';
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: text_email('shop::order_placed.subject', ['number' => $this->order->number]));
    }
}
