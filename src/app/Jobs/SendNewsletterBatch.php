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

namespace Simplysmart\Shop\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Simplysmart\Shop\Models\NewsletterCampaign;
use Simplysmart\Shop\Newsletter\Campaigns;

/**
 * Partia wysyłki kampanii newslettera (Newsletter\Campaigns::sendBatch()); gdy zostali odbiorcy, zleca kolejną partię
 * po DELAY sekundach. Jedna partia kampanii naraz (WithoutOverlapping).
 */
final class SendNewsletterBatch implements ShouldQueue
{
    use Queueable;

    public const int DELAY = 30;

    public function __construct(
        public readonly int $campaignId,
    ) {
        $this->afterCommit();
    }

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [(new WithoutOverlapping('shop.newsletter.campaign.' . $this->campaignId))->releaseAfter(30)->expireAfter(600)];
    }

    public function handle(Campaigns $campaigns): void
    {
        $campaign = NewsletterCampaign::query()->find($this->campaignId);
        if ($campaign instanceof NewsletterCampaign && $campaigns->sendBatch($campaign)) {
            self::dispatch($this->campaignId)->delay(self::DELAY);
        }
    }
}
