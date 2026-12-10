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

namespace Simplysmart\Shop\View\Composers;

use Illuminate\Contracts\View\View;
use Illuminate\Routing\Router;
use Simplysmart\Shop\Http\Controllers\Storefront\NewsletterController;
use Simplysmart\Shop\Http\Controllers\Storefront\PageController;
use Simplysmart\Shop\Queries\StorefrontFooter;
use Simplysmart\Shop\Storefront\StorefrontContext;

/**
 * Kolumny stopki witryny (`shop::components.footer`) z panelu — tylko gdy witryna działa (trasy z routes/root.php)
 * i ma organizację, formularz newslettera (etap 10c) oraz odnośnik do kanału zgłoszeń
 * sygnalistów polygonu (etap 10b); ekrany logowania i konta poza
 * witryną dostają samą kolumnę konta.
 */
final readonly class StorefrontFooterComposer
{
    /** Formularz kanału zgłoszeń sygnalistów polygonu dla organizacji sklepu (etap 10b). */
    public const string WHISTLEBLOWING_ROUTE = 'polygon.whistleblowing.create';

    public function __construct(
        private StorefrontContext $context,
        private StorefrontFooter $footer,
        private Router $router,
    ) {}

    public function compose(View $view): void
    {
        $organization = $this->router->has(PageController::PAGE) ? $this->context->configured() : null;

        $view->with([
            'columns' => $organization === null ? [] : $this->footer->columns($organization, $this->context->locale(), $this->context->defaultLocale()),
            'newsletterUrl' => $organization === null || ! $this->router->has(NewsletterController::SUBSCRIBE) ? null : route(NewsletterController::SUBSCRIBE),
            'whistleblowingUrl' => $organization === null || ! $this->router->has(self::WHISTLEBLOWING_ROUTE) ? null : route(self::WHISTLEBLOWING_ROUTE, ['organization' => $organization->token]),
        ]);
    }
}
