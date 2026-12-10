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

namespace Simplysmart\Shop\Storefront;

use Illuminate\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Catalog\CatalogSettings;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Kontekst witryny: organizacja, której katalog witryna pokazuje (`shop.storefront.organization` — token organizacji,
 * env `SHOP_ORGANIZATION`), i język treści (język aplikacji, jeśli jest wśród języków sklepu, inaczej domyślny).
 * Bez skonfigurowanej organizacji strony katalogu odpowiadają 404, a nagłówek nie ma menu kategorii.
 */
final class StorefrontContext
{
    private ?Organization $organization = null;

    private bool $resolved = false;

    public function __construct(
        private readonly Repository $config,
        private readonly Application $app,
        private readonly CatalogSettings $settings,
    ) {}

    public function configured(): ?Organization
    {
        if (! $this->resolved) {
            $this->resolved = true;
            $token = $this->config->get('shop.storefront.organization');

            if (is_string($token) && $token !== '') {
                $query = Organization::query();
                $query->where(ColumnNames::TOKEN, $token);
                $this->organization = $query->first();
            }
        }

        return $this->organization;
    }

    public function organization(): Organization
    {
        return $this->configured() ?? throw new NotFoundHttpException();
    }

    public function locale(): string
    {
        $locale = $this->app->getLocale();

        return in_array($locale, $this->settings->locales(), true) ? $locale : $this->settings->defaultLocale();
    }

    public function defaultLocale(): string
    {
        return $this->settings->defaultLocale();
    }

    public function perPage(): int
    {
        return max(1, $this->config->integer('shop.storefront.per_page', 24));
    }
}
