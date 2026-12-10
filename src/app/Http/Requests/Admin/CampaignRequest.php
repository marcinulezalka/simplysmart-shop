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

namespace Simplysmart\Shop\Http\Requests\Admin;

use Illuminate\Validation\Rule;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Shop\Models\NewsletterCampaign;

/**
 * Kampania newslettera (ekran „Kampanie”): temat, treść w Markdown i język odbiorców (pusty — wszyscy, inaczej jeden
 * z języków sklepu).
 */
final class CampaignRequest extends AdminFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ColumnNames::NAME => ['required', 'string', 'max:200'],
            NewsletterCampaign::BODY => ['required', 'string', 'max:' . NewsletterCampaign::BODY_MAX_LENGTH],
            NewsletterCampaign::LOCALE => ['nullable', Rule::in($this->locales())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ColumnNames::NAME => text_data('shop::' . NewsletterCampaign::class, ColumnNames::NAME),
            NewsletterCampaign::BODY => text_data('shop::' . NewsletterCampaign::class, NewsletterCampaign::BODY),
        ];
    }

    public function subject(): string
    {
        return RequestInput::required($this, ColumnNames::NAME);
    }

    public function body(): string
    {
        return RequestInput::required($this, NewsletterCampaign::BODY);
    }

    public function campaignLocale(): ?string
    {
        return RequestInput::text($this, NewsletterCampaign::LOCALE);
    }
}
