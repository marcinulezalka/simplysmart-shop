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
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Simplysmart\Polygon\Mail\ZoneMailable;
use Simplysmart\Shop\Models\NewsletterCampaign;
use Simplysmart\Shop\Models\NewsletterSubscriber;

/**
 * Kampania newslettera (widok `shop::mail.newsletter`): temat i treść z Markdown jako bezpieczny HTML, odnośnik wypisu
 * w stopce i nagłówki `List-Unsubscribe` z `List-Unsubscribe-Post` (wypis jednym kliknięciem, RFC 8058). Wysyłka
 * testowa — bez odnośników wypisu.
 */
final class NewsletterMail extends ZoneMailable implements ShouldQueue
{
    use SerializesModels;

    public function __construct(
        string $zoneName,
        public NewsletterCampaign $campaign,
        public NewsletterSubscriber $subscriber,
        public ?string $unsubscribeUrl,
        public ?string $oneClickUrl,
    ) {
        parent::__construct($zoneName);
        $this->locale($subscriber->locale);
    }

    protected function template(): string
    {
        return 'newsletter';
    }

    protected function subjectKey(): string
    {
        return 'newsletter_confirm.subject';
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->campaign->name);
    }

    public function headers(): Headers
    {
        return new Headers(text: $this->oneClickUrl === null ? [] : [
            'List-Unsubscribe' => '<' . $this->oneClickUrl . '>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }
}
