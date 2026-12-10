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
use Simplysmart\Shop\Enums\CampaignStatus;

/**
 * Kampania newslettera (`shop_newsletter_campaigns`): `name` — temat, treść w Markdown, język odbiorców (null —
 * wszyscy), stan (Enums\CampaignStatus), liczba odbiorców i wysłanych, czas rozpoczęcia i zakończenia wysyłki.
 * Doręczenia: `shop_newsletter_deliveries`.
 *
 * @property int $organization_id
 * @property string $body
 * @property string|null $locale
 * @property CampaignStatus $status
 * @property int $recipients
 * @property int $sent
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $finished_at
 */
final class NewsletterCampaign extends DataModel
{
    use BelongsToOrganization;

    public const string TABLE = 'shop_newsletter_campaigns';

    public const string FOREIGN_KEY = 'campaign_id';

    public const string BODY = 'body';

    public const int BODY_MAX_LENGTH = 50000;

    public const string LOCALE = 'locale';

    public const string RECIPIENTS = 'recipients';

    public const string SENT = 'sent';

    public const string STARTED_AT = 'started_at';

    public const string FINISHED_AT = 'finished_at';

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [ColumnNames::STATUS => 'draft', ColumnNames::IS_ACTIVE => true, self::RECIPIENTS => 0, self::SENT => 0];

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
            self::BODY => 'string',
            self::LOCALE => 'string',
            ColumnNames::STATUS => CampaignStatus::class,
            self::RECIPIENTS => 'integer',
            self::SENT => 'integer',
            self::STARTED_AT => 'immutable_datetime',
            self::FINISHED_AT => 'immutable_datetime',
        ];
    }
}
