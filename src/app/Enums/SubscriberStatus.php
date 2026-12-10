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

namespace Simplysmart\Shop\Enums;

/**
 * Stan subskrybenta newslettera (`shop_newsletter_subscribers.status`): czeka na potwierdzenie z e-maila (double
 * opt-in), potwierdzony (dostaje kampanie) albo wypisany. Etykiety: `shop::enums.subscriber_status.*`.
 */
enum SubscriberStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Unsubscribed = 'unsubscribed';

    public function label(): string
    {
        return text('shop::enums.subscriber_status.' . $this->value);
    }
}
