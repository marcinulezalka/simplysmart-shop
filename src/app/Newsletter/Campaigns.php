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

namespace Simplysmart\Shop\Newsletter;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Enums\CampaignStatus;
use Simplysmart\Shop\Enums\SubscriberStatus;
use Simplysmart\Shop\Jobs\SendNewsletterBatch;
use Simplysmart\Shop\Mail\NewsletterMail;
use Simplysmart\Shop\Models\NewsletterCampaign;
use Simplysmart\Shop\Models\NewsletterDelivery;
use Simplysmart\Shop\Models\NewsletterSubscriber;
use Simplysmart\Shop\Providers\ShopServiceProvider;

/**
 * Kampanie newslettera: zapis szkicu (temat, Markdown, język odbiorców), wysyłka testowa na wskazany adres, start
 * wysyłki (liczba odbiorców — potwierdzeni subskrybenci w języku kampanii; zadanie Jobs\SendNewsletterBatch) i partia
 * wysyłki: BATCH kolejnych odbiorców bez doręczenia tej kampanii, każde doręczenie zapisane, więc ponowiona partia nie
 * wysyła drugi raz; ostatnia partia kończy kampanię.
 */
final readonly class Campaigns
{
    public const int BATCH = 100;

    public function __construct(
        private Mailer $mailer,
        private Subscriptions $subscriptions,
    ) {}

    public function save(NewsletterCampaign $campaign, string $subject, string $body, ?string $locale): void
    {
        $campaign->forceFill([ColumnNames::NAME => $subject, NewsletterCampaign::BODY => $body, NewsletterCampaign::LOCALE => $locale])->save();
    }

    public function sendTest(NewsletterCampaign $campaign, string $email): void
    {
        $preview = (new NewsletterSubscriber())->forceFill([NewsletterSubscriber::EMAIL => $email, NewsletterSubscriber::LOCALE => $campaign->locale ?? 'pl']);
        $this->mailer->to($email)->send((new NewsletterMail(ShopServiceProvider::ZONE, $campaign, $preview, null, null))->forOrganization($campaign->organization_id));
    }

    public function start(NewsletterCampaign $campaign): void
    {
        if ($campaign->status !== CampaignStatus::Draft) {
            return;
        }
        $campaign->forceFill([
            ColumnNames::STATUS => CampaignStatus::Sending,
            NewsletterCampaign::RECIPIENTS => $this->recipients($campaign)->count(),
            NewsletterCampaign::STARTED_AT => CarbonImmutable::now(),
        ])->save();
        SendNewsletterBatch::dispatch($campaign->id);
    }

    /**
     * @return bool true — zostali odbiorcy na kolejną partię
     */
    public function sendBatch(NewsletterCampaign $campaign): bool
    {
        if ($campaign->status !== CampaignStatus::Sending) {
            return false;
        }
        $query = $this->recipients($campaign);
        $query->whereNotExists(static function (QueryBuilder $deliveries) use ($campaign): void {
            $deliveries->from(NewsletterDelivery::TABLE)
                ->whereColumn(NewsletterDelivery::TABLE . '.' . NewsletterSubscriber::FOREIGN_KEY, NewsletterSubscriber::TABLE . '.' . ColumnNames::ID)
                ->where(NewsletterDelivery::TABLE . '.' . NewsletterCampaign::FOREIGN_KEY, $campaign->id);
        })->orderBy(ColumnNames::ID)->limit(self::BATCH);
        $batch = $query->get();
        foreach ($batch as $subscriber) {
            (new NewsletterDelivery())->forceFill([NewsletterCampaign::FOREIGN_KEY => $campaign->id, NewsletterSubscriber::FOREIGN_KEY => $subscriber->id])->save();
            $this->mailer->to($subscriber->email)->queue((new NewsletterMail(
                ShopServiceProvider::ZONE,
                $campaign,
                $subscriber,
                $this->subscriptions->unsubscribeUrl($subscriber),
                $this->subscriptions->unsubscribeUrl($subscriber, true),
            ))->forOrganization($campaign->organization_id));
        }
        $campaign->forceFill([NewsletterCampaign::SENT => $campaign->sent + $batch->count()])->save();
        if ($batch->count() < self::BATCH) {
            $campaign->forceFill([ColumnNames::STATUS => CampaignStatus::Sent, NewsletterCampaign::FINISHED_AT => CarbonImmutable::now()])->save();

            return false;
        }

        return true;
    }

    /**
     * @return Builder<NewsletterSubscriber>
     */
    private function recipients(NewsletterCampaign $campaign): Builder
    {
        $query = NewsletterSubscriber::query();
        $query->where(Organization::FOREIGN_KEY, $campaign->organization_id)->where(ColumnNames::STATUS, SubscriberStatus::Confirmed->value);
        if ($campaign->locale !== null) {
            $query->where(NewsletterSubscriber::LOCALE, $campaign->locale);
        }

        return $query;
    }
}
