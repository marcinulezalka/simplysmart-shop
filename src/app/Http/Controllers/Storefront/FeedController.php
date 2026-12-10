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

use Illuminate\Config\Repository;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Response;
use Simplysmart\Polygon\Support\PolygonConfig;
use Simplysmart\Shop\Catalog\CatalogSettings;
use Simplysmart\Shop\Feeds\CeneoFeed;
use Simplysmart\Shop\Feeds\FeedItems;
use Simplysmart\Shop\Feeds\GoogleFeed;
use Simplysmart\Shop\Storefront\StorefrontContext;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Feedy produktowe witryny (etap 10d, publicznie, bez sesji): Google Merchant i katalog Meta w każdym języku sklepu
 * (`/feeds/google-{język}.xml`, `/feeds/meta-{język}.xml`) i Ceneo w języku domyślnym (`/feeds/ceneo.xml`), w pamięci
 * podręcznej przez `shop.feeds.ttl` sekund.
 */
final readonly class FeedController
{
    public const string GOOGLE = 'shop.storefront.feeds.google';

    public const string META = 'shop.storefront.feeds.meta';

    public const string CENEO = 'shop.storefront.feeds.ceneo';

    public const int DEFAULT_TTL = 3600;

    public function __construct(
        private StorefrontContext $context,
        private CatalogSettings $catalog,
        private FeedItems $items,
        private Cache $cache,
        private Repository $config,
    ) {}

    public function google(string $locale): Response
    {
        return $this->googleLike('google', $locale);
    }

    public function meta(string $locale): Response
    {
        return $this->googleLike('meta', $locale);
    }

    public function ceneo(): Response
    {
        $locale = $this->catalog->defaultLocale();

        return $this->respond('ceneo', $locale, fn(): string => CeneoFeed::xml($this->items->for($this->context->organization(), $locale, $locale)));
    }

    private function googleLike(string $kind, string $locale): Response
    {
        if (! in_array($locale, $this->catalog->locales(), true)) {
            throw new NotFoundHttpException();
        }
        $organization = $this->context->organization();

        return $this->respond($kind, $locale, fn(): string => GoogleFeed::xml(
            $this->items->for($organization, $locale, $this->catalog->defaultLocale()),
            $organization->name,
            route(PageController::HOME),
            $this->config->string(PolygonConfig::CURRENCY, 'PLN'),
        ));
    }

    /**
     * @param \Closure(): string $build
     */
    private function respond(string $kind, string $locale, \Closure $build): Response
    {
        $key = 'shop.feeds.' . $kind . '.' . $locale . '.' . $this->context->organization()->id;
        $xml = $this->cache->remember($key, max(60, $this->config->integer('shop.feeds.ttl', self::DEFAULT_TTL)), $build);

        return new Response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
