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

namespace Simplysmart\Shop\Http\Controllers\Storefront;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Cart\CurrentCart;
use Simplysmart\Shop\Models\NewsletterSubscriber;
use Simplysmart\Shop\Newsletter\Subscriptions;
use Simplysmart\Shop\Storefront\StorefrontContext;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Newsletter na witrynie (etap 10c): zapis ze stopki (zgoda wymagana, pułapka na boty `website`; komunikat zawsze ten
 * sam — formularz nie zdradza, kto jest na liście), potwierdzenie z podpisanego odnośnika (double opt-in), strona wypisu
 * z przyciskiem (podpisany stały odnośnik ze stopki maila — skaner poczty go nie wypisze) i wypis jednym kliknięciem
 * z nagłówka List-Unsubscribe (POST poza sesją i CSRF, podpisany).
 */
final readonly class NewsletterController
{
    public const string SUBSCRIBE = 'shop.storefront.newsletter.subscribe';

    public const string CONFIRM = 'shop.storefront.newsletter.confirm';

    public const string UNSUBSCRIBE = 'shop.storefront.newsletter.unsubscribe';

    public const string ONE_CLICK = 'shop.storefront.newsletter.one-click';

    public const string EMAIL = 'newsletter_email';

    public const string CONSENT = 'newsletter_consent';

    public const string HONEYPOT = 'website';

    public function __construct(
        private Subscriptions $subscriptions,
        private StorefrontContext $context,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function subscribe(Request $request, CurrentCart $cart): RedirectResponse
    {
        $data = $request->validate([
            self::EMAIL => ['required', 'string', 'email:rfc', 'max:255'],
            self::CONSENT => ['accepted'],
        ], [], [self::EMAIL => text('shop::newsletter.email'), self::CONSENT => text('shop::newsletter.consent_attribute')]);
        if (! $request->filled(self::HONEYPOT)) {
            $this->subscriptions->subscribe($this->context->organization(), is_string($data[self::EMAIL] ?? null) ? $data[self::EMAIL] : '', $this->context->locale(), NewsletterSubscriber::SOURCE_FOOTER, text('shop::newsletter.consent'), $request->ip(), $cart->customer());
        }

        return $this->redirect->back()->with(StatusMessage::KEY, text('shop::newsletter.check_inbox'));
    }

    public function confirm(Request $request, string $subscriber): View
    {
        $record = $this->find($subscriber);
        $this->subscriptions->confirm($record, $request->ip());

        return $this->views->make('shop::storefront.newsletter', ['message' => text('shop::newsletter.confirmed'), 'action' => null]);
    }

    public function unsubscribe(Request $request, string $subscriber): View
    {
        $record = $this->find($subscriber);

        return $this->views->make('shop::storefront.newsletter', [
            'message' => text('shop::newsletter.unsubscribe_question', ['email' => $record->email]),
            'action' => $this->subscriptions->unsubscribeUrl($record, true),
        ]);
    }

    /**
     * Wypis: POST z przycisku strony wypisu albo z klienta poczty (List-Unsubscribe-Post).
     */
    public function oneClick(Request $request, string $subscriber): View
    {
        $this->subscriptions->unsubscribe($this->find($subscriber), $request->ip());

        return $this->views->make('shop::storefront.newsletter', ['message' => text('shop::newsletter.unsubscribed'), 'action' => null]);
    }

    private function find(string $token): NewsletterSubscriber
    {
        $query = NewsletterSubscriber::query();
        $query->where(ColumnNames::TOKEN, $token)->where(Organization::FOREIGN_KEY, $this->context->organization()->id);

        return $query->first() ?? throw new NotFoundHttpException();
    }
}
