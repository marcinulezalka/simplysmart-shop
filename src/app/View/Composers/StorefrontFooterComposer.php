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
use Simplysmart\Shop\Http\Controllers\Storefront\PageController;
use Simplysmart\Shop\Queries\StorefrontFooter;
use Simplysmart\Shop\Storefront\StorefrontContext;

/**
 * Kolumny stopki witryny (`shop::components.footer`) z panelu — tylko gdy witryna działa (trasy z routes/root.php)
 * i ma organizację; ekrany logowania i konta poza witryną dostają samą kolumnę konta.
 */
final readonly class StorefrontFooterComposer
{
    public function __construct(
        private StorefrontContext $context,
        private StorefrontFooter $footer,
        private Router $router,
    ) {}

    public function compose(View $view): void
    {
        $organization = $this->router->has(PageController::PAGE) ? $this->context->configured() : null;

        $view->with('columns', $organization === null ? [] : $this->footer->columns($organization, $this->context->locale(), $this->context->defaultLocale()));
    }
}
