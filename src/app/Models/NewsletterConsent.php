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
 * Wpis dziennika zgód newslettera (`shop_newsletter_consents`, tylko dopisywany): subskrybent, działanie (zapis,
 * potwierdzenie, wypis), treść zgody pokazana przy zapisie, adres IP i czas — dowód zgody na komunikację marketingową.
 *
 * @property int $id
 * @property int $subscriber_id
 * @property string $action
 * @property string|null $consent_text
 * @property string|null $ip
 */
final class NewsletterConsent extends Model
{
    public const string TABLE = 'shop_newsletter_consents';

    public const string ACTION = 'action';

    public const string SUBSCRIBED = 'subscribed';

    public const string CONFIRMED = 'confirmed';

    public const string UNSUBSCRIBED = 'unsubscribed';

    public const string CONSENT_TEXT = 'consent_text';

    public const string IP = 'ip';

    protected $table = self::TABLE;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            NewsletterSubscriber::FOREIGN_KEY => 'integer',
            self::ACTION => 'string',
            self::CONSENT_TEXT => 'string',
            self::IP => 'string',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
