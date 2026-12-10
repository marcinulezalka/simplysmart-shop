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

namespace Simplysmart\Shop\Http\Controllers\Admin;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Catalog\CatalogSettings;
use Simplysmart\Shop\Enums\CampaignStatus;
use Simplysmart\Shop\Enums\SubscriberStatus;
use Simplysmart\Shop\Http\Requests\Admin\CampaignRequest;
use Simplysmart\Shop\Models\NewsletterCampaign;
use Simplysmart\Shop\Models\NewsletterSubscriber;
use Simplysmart\Shop\Newsletter\Campaigns;
use Simplysmart\Shop\Support\AdminContext;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Newsletter w panelu (`promotions.manage`, etap 10c): kampanie (lista, szkic — temat, Markdown, język; zmiana
 * i usunięcie szkicu, wysyłka testowa, start wysyłki partiami) i subskrybenci (liczby wg stanu, wyszukiwanie po e-mailu,
 * eksport potwierdzonych do CSV).
 */
final readonly class NewsletterController
{
    public const string CAMPAIGNS = 'newsletter.campaigns.index';

    public const string CAMPAIGN = 'newsletter.campaigns.edit';

    public const string SUBSCRIBERS = 'newsletter.subscribers.index';

    public const int PER_PAGE = 50;

    public function __construct(
        private AdminContext $context,
        private Campaigns $campaigns,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function campaigns(CatalogSettings $catalog): View
    {
        $query = NewsletterCampaign::query();
        $query->where(Organization::FOREIGN_KEY, $this->context->organization()->id)->orderByDesc(ColumnNames::ID);

        return $this->views->make('shop::admin.newsletter.campaigns', ['campaigns' => $query->paginate(self::PER_PAGE), 'locales' => $catalog->locales()]);
    }

    public function store(CampaignRequest $request): RedirectResponse
    {
        $campaign = (new NewsletterCampaign())->forceFill([Organization::FOREIGN_KEY => $this->context->organization()->id]);
        $this->campaigns->save($campaign, $request->subject(), $request->body(), $request->campaignLocale());

        return $this->back($campaign, text('shop::admin.newsletter.saved'));
    }

    public function edit(CatalogSettings $catalog, string $campaign): View
    {
        return $this->views->make('shop::admin.newsletter.campaign', ['campaign' => $this->find($campaign), 'locales' => $catalog->locales()]);
    }

    public function update(CampaignRequest $request, string $campaign): RedirectResponse
    {
        $record = $this->draft($campaign);
        $this->campaigns->save($record, $request->subject(), $request->body(), $request->campaignLocale());

        return $this->back($record, text('shop::admin.newsletter.saved'));
    }

    public function destroy(string $campaign): RedirectResponse
    {
        $this->draft($campaign)->delete();

        return $this->redirect->route($this->context->route(self::CAMPAIGNS))->with(StatusMessage::KEY, text('shop::admin.newsletter.deleted'));
    }

    /**
     * @throws ValidationException gdy adres testowy jest zły
     */
    public function test(Request $request, string $campaign): RedirectResponse
    {
        $record = $this->find($campaign);
        $email = $request->validate(['email' => ['required', 'string', 'email:rfc', 'max:255']])['email'];
        $this->campaigns->sendTest($record, is_string($email) ? $email : '');

        return $this->back($record, text('shop::admin.newsletter.tested'));
    }

    public function send(string $campaign): RedirectResponse
    {
        $record = $this->draft($campaign);
        $this->campaigns->start($record);

        return $this->back($record, text('shop::admin.newsletter.started', ['count' => local_number($record->recipients)]));
    }

    public function subscribers(Request $request): View
    {
        $organization = $this->context->organization();
        $search = RequestInput::text($request, 'q');
        $query = NewsletterSubscriber::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->orderByDesc(ColumnNames::ID);
        if ($search !== null) {
            $query->where(NewsletterSubscriber::EMAIL, 'like', '%' . addcslashes(Str::lower($search), '%_\\') . '%');
        }
        $counts = [];
        foreach (SubscriberStatus::cases() as $status) {
            $counts[$status->value] = NewsletterSubscriber::query()->where(Organization::FOREIGN_KEY, $organization->id)->where(ColumnNames::STATUS, $status->value)->count();
        }

        return $this->views->make('shop::admin.newsletter.subscribers', ['subscribers' => $query->paginate(self::PER_PAGE)->withQueryString(), 'counts' => $counts, 'search' => $search]);
    }

    public function export(): StreamedResponse
    {
        $organizationId = $this->context->organization()->id;

        return new StreamedResponse(static function () use ($organizationId): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, ['email', 'locale', 'source', 'confirmed_at'], escape: '');
            $query = NewsletterSubscriber::query();
            $query->where(Organization::FOREIGN_KEY, $organizationId)->where(ColumnNames::STATUS, SubscriberStatus::Confirmed->value);
            foreach ($query->lazyById() as $subscriber) {
                fputcsv($out, array_map(self::cell(...), [$subscriber->email, $subscriber->locale, $subscriber->source, $subscriber->confirmed_at?->toIso8601String() ?? '']), escape: '');
            }
            fclose($out);
        }, 200, ['Content-Type' => 'text/csv; charset=utf-8', 'Content-Disposition' => 'attachment; filename="newsletter.csv"']);
    }

    /**
     * Komórka CSV bezpieczna dla arkuszy: tekst zaczynający się od `=`, `+`, `-`, `@` dostaje apostrof (nie jest formułą).
     */
    public static function cell(string $value): string
    {
        return in_array(substr($value, 0, 1), ['=', '+', '-', '@', "\t", "\r"], true) ? "'" . $value : $value;
    }

    private function find(string $token): NewsletterCampaign
    {
        $query = NewsletterCampaign::query();
        $query->where(Organization::FOREIGN_KEY, $this->context->organization()->id)->where(ColumnNames::TOKEN, $token);

        return $query->first() ?? throw new NotFoundHttpException();
    }

    private function draft(string $token): NewsletterCampaign
    {
        $campaign = $this->find($token);
        if ($campaign->status !== CampaignStatus::Draft) {
            throw ValidationException::withMessages(['campaign' => text('shop::admin.newsletter.not_draft')]);
        }

        return $campaign;
    }

    private function back(NewsletterCampaign $campaign, string $message): RedirectResponse
    {
        return $this->redirect->route($this->context->route(self::CAMPAIGN), ['campaign' => $campaign->token])->with(StatusMessage::KEY, $message);
    }
}
