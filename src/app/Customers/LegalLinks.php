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

namespace Simplysmart\Shop\Customers;

use Illuminate\Config\Repository;
use Illuminate\Routing\Router;
use Simplysmart\Polygon\Enums\LegalDocumentType;
use Simplysmart\Shop\Http\Controllers\Storefront\PageController;

/**
 * Odnośniki do dokumentów w zgodzie rejestracji: regulamin to strona witryny o slugu `shop.account.terms_page`
 * (SHOP_TERMS_PAGE, etap 4), polityka prywatności — dokument prawny polygonu (`polygon.legal.show`). Bez trasy — null
 * (zgoda bez odnośnika).
 */
final readonly class LegalLinks
{
    public const string PRIVACY_ROUTE = 'polygon.legal.show';

    public function __construct(
        private Router $router,
        private Repository $config,
    ) {}

    public function terms(): ?string
    {
        $slug = $this->config->string('shop.account.terms_page', 'regulamin');

        return $this->router->has(PageController::PAGE) && $slug !== '' ? route(PageController::PAGE, ['slug' => $slug]) : null;
    }

    public function privacy(): ?string
    {
        return $this->router->has(self::PRIVACY_ROUTE) ? route(self::PRIVACY_ROUTE, ['document' => LegalDocumentType::Privacy->value]) : null;
    }
}
