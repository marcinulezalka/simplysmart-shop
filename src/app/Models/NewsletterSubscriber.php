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

use Carbon\CarbonImmutable;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\DataModel;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\Relations\BelongsToOrganization;
use Simplysmart\Shop\Enums\SubscriberStatus;

/**
 * Subskrybent newslettera organizacji (`shop_newsletter_subscribers`): e-mail (unikalny w organizacji; `name` — ten
 * sam e-mail), język, stan (Enums\SubscriberStatus), źródło zapisu (stopka, zamówienie), konto klienta, czasy zapisu,
 * potwierdzenia i wypisu. `token` jest kluczem podpisanych odnośników potwierdzenia i wypisu. Zgody: `shop_newsletter_consents`.
 *
 * @property int $organization_id
 * @property string $email
 * @property string $locale
 * @property SubscriberStatus $status
 * @property string $source
 * @property int|null $shop_account_id
 * @property CarbonImmutable|null $subscribed_at
 * @property CarbonImmutable|null $confirmed_at
 * @property CarbonImmutable|null $unsubscribed_at
 */
final class NewsletterSubscriber extends DataModel
{
    use BelongsToOrganization;

    public const string TABLE = 'shop_newsletter_subscribers';

    public const string FOREIGN_KEY = 'subscriber_id';

    public const string EMAIL = 'email';

    public const string LOCALE = 'locale';

    public const string SOURCE = 'source';

    public const string SOURCE_FOOTER = 'footer';

    public const string SOURCE_CHECKOUT = 'checkout';

    public const string SUBSCRIBED_AT = 'subscribed_at';

    public const string CONFIRMED_AT = 'confirmed_at';

    public const string UNSUBSCRIBED_AT = 'unsubscribed_at';

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [ColumnNames::STATUS => 'pending', ColumnNames::IS_ACTIVE => true];

    public function usesRecordStatus(): bool
    {
        return false;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            Organization::FOREIGN_KEY => 'integer',
            self::EMAIL => 'string',
            self::LOCALE => 'string',
            ColumnNames::STATUS => SubscriberStatus::class,
            self::SOURCE => 'string',
            ShopAccount::FOREIGN_KEY => 'integer',
            self::SUBSCRIBED_AT => 'immutable_datetime',
            self::CONFIRMED_AT => 'immutable_datetime',
            self::UNSUBSCRIBED_AT => 'immutable_datetime',
        ];
    }
}
