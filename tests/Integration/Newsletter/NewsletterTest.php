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

namespace Simplysmart\Shop\Tests\Integration\Newsletter;

use Illuminate\Support\Facades\Mail;
use Simplysmart\Shop\Enums\CampaignStatus;
use Simplysmart\Shop\Enums\SubscriberStatus;
use Simplysmart\Shop\Http\Controllers\Admin\NewsletterController as AdminNewsletterController;
use Simplysmart\Shop\Http\Controllers\Storefront\NewsletterController;
use Simplysmart\Shop\Mail\NewsletterConfirmMail;
use Simplysmart\Shop\Mail\NewsletterMail;
use Simplysmart\Shop\Models\NewsletterCampaign;
use Simplysmart\Shop\Models\NewsletterConsent;
use Simplysmart\Shop\Models\NewsletterDelivery;
use Simplysmart\Shop\Models\NewsletterSubscriber;
use Simplysmart\Shop\Newsletter\Campaigns;
use Simplysmart\Shop\Newsletter\Subscriptions;
use Simplysmart\Shop\Tests\Integration\Storefront\StorefrontTestCase;

/**
 * Newsletter: zapis ze stopki z double opt-in (zgoda w dzienniku, pułapka na boty, potwierdzony adres nie dostaje
 * drugiego maila), potwierdzenie i wypis podpisanymi odnośnikami (wypis — POST bez CSRF), kampania tylko do
 * potwierdzonych w jej języku, z nagłówkiem List-Unsubscribe i bez drugiej wysyłki.
 */
class NewsletterTest extends StorefrontTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_footer_signup_needs_confirmation_and_logs_consent(): void
    {
        $this->get('/')->assertOk()->assertSee(route(NewsletterController::SUBSCRIBE), false);
        $this->post(route(NewsletterController::SUBSCRIBE), ['newsletter_email' => 'Ola@Example.com'])->assertSessionHasErrors('newsletter_consent');
        $this->post(route(NewsletterController::SUBSCRIBE), ['newsletter_email' => 'bot@example.com', 'newsletter_consent' => '1', 'website' => 'spam'])->assertSessionHasNoErrors();
        $this->post(route(NewsletterController::SUBSCRIBE), ['newsletter_email' => 'Ola@Example.com', 'newsletter_consent' => '1'])->assertSessionHasNoErrors();

        $subscriber = NewsletterSubscriber::query()->sole();
        $this->assertSame(['ola@example.com', SubscriberStatus::Pending, 'footer'], [$subscriber->email, $subscriber->status, $subscriber->source]);
        $consent = NewsletterConsent::query()->sole();
        $this->assertSame([NewsletterConsent::SUBSCRIBED, text('shop::newsletter.consent'), '127.0.0.1'], [$consent->action, $consent->consent_text, $consent->ip]);
        $confirmUrl = null;
        Mail::assertQueued(NewsletterConfirmMail::class, static function (NewsletterConfirmMail $mail) use (&$confirmUrl): bool {
            $confirmUrl = $mail->confirmUrl;

            return $mail->hasTo('ola@example.com');
        });

        $this->get(route(NewsletterController::CONFIRM, ['subscriber' => $subscriber->token]))->assertForbidden();
        $this->get((string) $confirmUrl)->assertOk()->assertSee(text('shop::newsletter.confirmed'));
        $this->assertSame(SubscriberStatus::Confirmed, $subscriber->refresh()->status);

        $this->post(route(NewsletterController::SUBSCRIBE), ['newsletter_email' => 'ola@example.com', 'newsletter_consent' => '1']);
        Mail::assertQueuedCount(1);
    }

    public function test_a_pending_address_is_not_flooded_with_confirmations(): void
    {
        $subscriptions = $this->app->make(Subscriptions::class);
        $subscriptions->subscribe($this->shop, 'cel@example.com', 'pl', 'footer', 'zgoda', null);
        $subscriptions->subscribe($this->shop, 'cel@example.com', 'pl', 'footer', 'zgoda', null);
        Mail::assertQueuedCount(1);

        $this->travel(Subscriptions::RESEND_MINUTES + 1)->minutes();
        $subscriptions->subscribe($this->shop, 'cel@example.com', 'pl', 'footer', 'zgoda', null);
        Mail::assertQueuedCount(2);
        $this->assertSame(["'=HYPERLINK(1)", 'jan@example.com'], [AdminNewsletterController::cell('=HYPERLINK(1)'), AdminNewsletterController::cell('jan@example.com')]);
    }

    public function test_unsubscribe_page_and_one_click_post(): void
    {
        $subscriber = $this->subscriber('jan@example.com', 'pl');
        $subscriptions = $this->app->make(Subscriptions::class);

        $this->get($subscriptions->unsubscribeUrl($subscriber))->assertOk()->assertSee('jan@example.com')->assertSee($subscriptions->unsubscribeUrl($subscriber, true), false);
        $this->assertSame(SubscriberStatus::Confirmed, $subscriber->refresh()->status, 'Samo otwarcie strony nie wypisuje.');
        $this->post(route(NewsletterController::ONE_CLICK, ['subscriber' => $subscriber->token]))->assertForbidden();
        $this->post($subscriptions->unsubscribeUrl($subscriber, true))->assertOk()->assertSee(text('shop::newsletter.unsubscribed'));

        $this->assertSame(SubscriberStatus::Unsubscribed, $subscriber->refresh()->status);
        $this->assertSame([NewsletterConsent::UNSUBSCRIBED], NewsletterConsent::query()->pluck('action')->all());
    }

    public function test_a_campaign_reaches_confirmed_subscribers_in_its_language_once(): void
    {
        $polish = $this->subscriber('a@example.com', 'pl');
        $this->subscriber('b@example.com', 'en');
        $pending = $this->subscriber('c@example.com', 'pl');
        $pending->forceFill(['status' => SubscriberStatus::Pending])->save();
        $campaigns = $this->app->make(Campaigns::class);
        $campaign = (new NewsletterCampaign())->forceFill(['organization_id' => $this->shop->id]);
        $campaigns->save($campaign, 'Wyprzedaż', "# Rabaty\n\n**-20%** na kurtki", 'pl');

        $campaigns->start($campaign);

        $this->assertSame([CampaignStatus::Sent, 1, 1], [$campaign->refresh()->status, $campaign->recipients, $campaign->sent]);
        $this->assertSame([$polish->id], NewsletterDelivery::query()->pluck('subscriber_id')->all());
        Mail::assertQueued(NewsletterMail::class, static fn(NewsletterMail $mail): bool => $mail->hasTo('a@example.com')
            && str_contains((string) $mail->headers()->text['List-Unsubscribe'], '/newsletter/') && $mail->render() !== '' && str_contains($mail->render(), '<strong>-20%</strong>'));
        $this->assertFalse($campaigns->sendBatch($campaign));
        Mail::assertQueuedCount(1);
    }

    private function subscriber(string $email, string $locale): NewsletterSubscriber
    {
        $subscriber = (new NewsletterSubscriber())->forceFill(['organization_id' => $this->shop->id, 'name' => $email, 'email' => $email, 'locale' => $locale, 'source' => 'footer', 'status' => SubscriberStatus::Confirmed, 'confirmed_at' => now()]);
        $subscriber->save();

        return $subscriber;
    }
}
