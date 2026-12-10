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
use Simplysmart\Shop\Models\Shipment;

/**
 * Zamówienie nadane: przewoźnik, numer przesyłki i odnośnik do śledzenia (widok `shop::mail.shipment-sent`). W kolejce,
 * w języku zamówienia.
 */
final class ShipmentSentMail extends ZoneMailable implements ShouldQueue
{
    use SerializesModels;

    public function __construct(
        string $zoneName,
        public Order $order,
        public Shipment $shipment,
    ) {
        parent::__construct($zoneName);
        $this->locale($order->locale);
    }

    protected function template(): string
    {
        return 'shipment-sent';
    }

    protected function subjectKey(): string
    {
        return 'shipment_sent.subject';
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: text_email('shop::shipment_sent.subject', ['number' => $this->order->number]));
    }
}
