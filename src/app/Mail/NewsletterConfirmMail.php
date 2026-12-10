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
use Illuminate\Queue\SerializesModels;
use Simplysmart\Polygon\Mail\ZoneMailable;
use Simplysmart\Shop\Models\NewsletterSubscriber;

/**
 * Potwierdzenie zapisu na newsletter (double opt-in, widok `shop::mail.newsletter-confirm`) z podpisanym odnośnikiem.
 * W kolejce, w języku subskrybenta.
 */
final class NewsletterConfirmMail extends ZoneMailable implements ShouldQueue
{
    use SerializesModels;

    public function __construct(
        string $zoneName,
        public NewsletterSubscriber $subscriber,
        public string $confirmUrl,
    ) {
        parent::__construct($zoneName);
        $this->locale($subscriber->locale);
    }

    protected function template(): string
    {
        return 'newsletter-confirm';
    }

    protected function subjectKey(): string
    {
        return 'newsletter_confirm.subject';
    }
}
