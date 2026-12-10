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
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\Page;
use Simplysmart\Shop\Models\PageTranslation;
use Simplysmart\Shop\Queries\StorefrontPages;
use Simplysmart\Shop\Storefront\SectionBlocks;
use Simplysmart\Shop\Storefront\StorefrontContext;
use Simplysmart\Shop\Storefront\Translations;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Strony witryny z sekcji (`routes/root.php`): strona główna na `/` (bez organizacji albo opublikowanej strony
 * głównej — strona zastępcza `shop::storefront.home`) i pozostałe strony pod `/strona/{slug}` (strona główna pod
 * własnym slugiem ma adres kanoniczny `/`).
 */
final readonly class PageController
{
    public const string HOME = 'shop.storefront.home';

    public const string PAGE = 'shop.storefront.page';

    public function __construct(
        private StorefrontContext $context,
        private StorefrontPages $pages,
        private SectionBlocks $blocks,
        private ViewFactory $views,
    ) {}

    public function home(): View
    {
        $organization = $this->context->configured();
        $page = $organization === null ? null : $this->pages->home($organization, $this->context->locale(), $this->context->defaultLocale());

        return $organization === null || $page === null ? $this->views->make('shop::storefront.home') : $this->render($organization, $page);
    }

    public function show(string $slug): View
    {
        $organization = $this->context->organization();
        $page = $this->pages->find($organization, $slug, $this->context->locale(), $this->context->defaultLocale());

        return $page === null ? throw new NotFoundHttpException() : $this->render($organization, $page);
    }

    private function render(Organization $organization, Page $page): View
    {
        $locale = $this->context->locale();
        $default = $this->context->defaultLocale();
        $translation = Translations::pick($page->translations, $locale, $default);

        if (! $translation instanceof PageTranslation) {
            throw new NotFoundHttpException();
        }

        return $this->views->make('shop::storefront.page', [
            'page' => $page,
            'translation' => $translation,
            'blocks' => $this->blocks->for($organization, $page, $locale, $default),
            'canonical' => $this->pages->url($page, $locale, $default),
        ]);
    }
}
