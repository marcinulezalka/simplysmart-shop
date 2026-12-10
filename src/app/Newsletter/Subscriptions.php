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
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Database\ConnectionInterface;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Enums\SubscriberStatus;
use Simplysmart\Shop\Http\Controllers\Storefront\NewsletterController;
use Simplysmart\Shop\Mail\NewsletterConfirmMail;
use Simplysmart\Shop\Models\NewsletterConsent;
use Simplysmart\Shop\Models\NewsletterSubscriber;
use Simplysmart\Shop\Models\ShopAccount;
use Simplysmart\Shop\Providers\ShopServiceProvider;

/**
 * Zapisy na newsletter z double opt-in: zapis (nowy, czekający albo wypisany adres dostaje e-mail z podpisanym
 * odnośnikiem potwierdzenia ważnym CONFIRM_DAYS dni; potwierdzony — nic, żeby formularz nie zdradzał, kto jest na
 * liście), potwierdzenie i wypis. Każde działanie trafia do dziennika zgód z treścią zgody i adresem IP.
 */
final readonly class Subscriptions
{
    public const int CONFIRM_DAYS = 7;

    /** Ponowny mail potwierdzenia na ten sam czekający adres najwcześniej po tylu minutach (ochrona przed zasypaniem cudzej skrzynki). */
    public const int RESEND_MINUTES = 15;

    public function __construct(
        private ConnectionInterface $database,
        private Mailer $mailer,
        private UrlGenerator $urls,
    ) {}

    public function subscribe(Organization $organization, string $email, string $locale, string $source, string $consentText, ?string $ip, ?ShopAccount $account = null): void
    {
        $email = mb_strtolower(trim($email));
        $subscriber = $this->database->transaction(function () use ($organization, $email, $locale, $source, $consentText, $ip, $account): ?NewsletterSubscriber {
            $query = NewsletterSubscriber::query();
            $query->where(Organization::FOREIGN_KEY, $organization->id)->where(NewsletterSubscriber::EMAIL, $email)->lockForUpdate();
            $subscriber = $query->first();
            if ($subscriber?->status === SubscriberStatus::Confirmed) {
                return null;
            }
            if ($subscriber?->status === SubscriberStatus::Pending && $subscriber->subscribed_at?->greaterThan(CarbonImmutable::now()->subMinutes(self::RESEND_MINUTES))) {
                return null;
            }
            $subscriber ??= (new NewsletterSubscriber())->forceFill([Organization::FOREIGN_KEY => $organization->id, ColumnNames::NAME => $email, NewsletterSubscriber::EMAIL => $email]);
            $subscriber->forceFill([
                NewsletterSubscriber::LOCALE => $locale,
                NewsletterSubscriber::SOURCE => $source,
                ColumnNames::STATUS => SubscriberStatus::Pending,
                ShopAccount::FOREIGN_KEY => $account->id ?? $subscriber->shop_account_id,
                NewsletterSubscriber::SUBSCRIBED_AT => CarbonImmutable::now(),
                NewsletterSubscriber::UNSUBSCRIBED_AT => null,
            ])->save();
            $this->log($subscriber, NewsletterConsent::SUBSCRIBED, $ip, $consentText);

            return $subscriber;
        });
        if ($subscriber instanceof NewsletterSubscriber) {
            $this->mailer->to($subscriber->email)->queue((new NewsletterConfirmMail(ShopServiceProvider::ZONE, $subscriber, $this->confirmUrl($subscriber)))->forOrganization($organization->id));
        }
    }

    public function confirm(NewsletterSubscriber $subscriber, ?string $ip): void
    {
        if ($subscriber->status === SubscriberStatus::Pending) {
            $subscriber->forceFill([ColumnNames::STATUS => SubscriberStatus::Confirmed, NewsletterSubscriber::CONFIRMED_AT => CarbonImmutable::now()])->save();
            $this->log($subscriber, NewsletterConsent::CONFIRMED, $ip);
        }
    }

    public function unsubscribe(NewsletterSubscriber $subscriber, ?string $ip): void
    {
        if ($subscriber->status !== SubscriberStatus::Unsubscribed) {
            $subscriber->forceFill([ColumnNames::STATUS => SubscriberStatus::Unsubscribed, NewsletterSubscriber::UNSUBSCRIBED_AT => CarbonImmutable::now()])->save();
            $this->log($subscriber, NewsletterConsent::UNSUBSCRIBED, $ip);
        }
    }

    public function confirmUrl(NewsletterSubscriber $subscriber): string
    {
        return $this->urls->temporarySignedRoute(NewsletterController::CONFIRM, CarbonImmutable::now()->addDays(self::CONFIRM_DAYS), ['subscriber' => $subscriber->token]);
    }

    /**
     * Stały podpisany adres wypisu (strona z przyciskiem) albo — $oneClick — adres POST z nagłówka List-Unsubscribe.
     */
    public function unsubscribeUrl(NewsletterSubscriber $subscriber, bool $oneClick = false): string
    {
        return $this->urls->signedRoute($oneClick ? NewsletterController::ONE_CLICK : NewsletterController::UNSUBSCRIBE, ['subscriber' => $subscriber->token]);
    }

    private function log(NewsletterSubscriber $subscriber, string $action, ?string $ip, ?string $consentText = null): void
    {
        (new NewsletterConsent())->forceFill([
            NewsletterSubscriber::FOREIGN_KEY => $subscriber->id,
            NewsletterConsent::ACTION => $action,
            NewsletterConsent::CONSENT_TEXT => $consentText,
            NewsletterConsent::IP => $ip,
        ])->save();
    }
}
