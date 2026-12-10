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
 * Stan kampanii newslettera (`shop_newsletter_campaigns.status`): szkic (można zmieniać), wysyłka (partiami przez
 * kolejkę) i wysłana. Etykiety: `shop::enums.campaign_status.*`.
 */
enum CampaignStatus: string
{
    case Draft = 'draft';
    case Sending = 'sending';
    case Sent = 'sent';

    public function label(): string
    {
        return text('shop::enums.campaign_status.' . $this->value);
    }
}
