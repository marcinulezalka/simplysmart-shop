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
use Simplysmart\Shop\Models\OrderReturn;

/**
 * Zwrot zgłoszony albo zmieniony (widok `shop::mail.return-updated`): numer zwrotu, stan z opisem kolejnego kroku, kwota
 * zwrotu i notatka sklepu. W kolejce, w języku zamówienia.
 */
final class ReturnUpdatedMail extends ZoneMailable implements ShouldQueue
{
    use SerializesModels;

    public function __construct(
        string $zoneName,
        public Order $order,
        public OrderReturn $orderReturn,
    ) {
        parent::__construct($zoneName);
        $this->locale($order->locale);
    }

    protected function template(): string
    {
        return 'return-updated';
    }

    protected function subjectKey(): string
    {
        return 'return_updated.subject';
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: text_email('shop::return_updated.subject', ['number' => $this->orderReturn->name, 'status' => $this->orderReturn->status->label()]));
    }
}
