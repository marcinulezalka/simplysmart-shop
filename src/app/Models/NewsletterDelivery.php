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

namespace Simplysmart\Shop\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Doręczenie kampanii subskrybentowi (`shop_newsletter_deliveries`, unikalne dla pary) — każda partia wysyłki pomija
 * subskrybentów, którzy już je mają, więc ponowiona partia nie wysyła drugi raz.
 *
 * @property int $id
 * @property int $campaign_id
 * @property int $subscriber_id
 */
final class NewsletterDelivery extends Model
{
    public const string TABLE = 'shop_newsletter_deliveries';

    protected $table = self::TABLE;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            NewsletterCampaign::FOREIGN_KEY => 'integer',
            NewsletterSubscriber::FOREIGN_KEY => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
