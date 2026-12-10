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
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Cart\CurrentCart;
use Simplysmart\Shop\Http\Controllers\Storefront\CartController;
use Simplysmart\Shop\Http\Controllers\Storefront\CatalogController;
use Simplysmart\Shop\Models\Cart;
use Simplysmart\Shop\Models\CartItem;
use Simplysmart\Shop\Queries\StorefrontCategories;
use Simplysmart\Shop\Storefront\MenuItem;
use Simplysmart\Shop\Storefront\StorefrontContext;

/**
 * Dane nagłówka witryny (`shop::components.header`): menu kategorii z mega menu, wyszukiwarka i koszyk z liczbą sztuk —
 * tylko gdy witryna działa (trasy z routes/root.php) i ma organizację; ekrany logowania i konta poza witryną dostają
 * nagłówek bez nich.
 */
final readonly class StorefrontHeaderComposer
{
    public function __construct(
        private StorefrontContext $context,
        private StorefrontCategories $categories,
        private Router $router,
        private Request $request,
        private CurrentCart $cart,
    ) {}

    public function compose(View $view): void
    {
        $organization = $this->router->has(CatalogController::SEARCH) ? $this->context->configured() : null;
        $cartUrl = $organization === null || ! $this->router->has(CartController::SHOW) ? null : route(CartController::SHOW);

        $view->with([
            'menu' => $organization === null ? [] : $this->menu($organization),
            'searchUrl' => $organization === null ? null : route(CatalogController::SEARCH),
            'search' => RequestInput::text($this->request, CatalogController::QUERY),
            'cartUrl' => $cartUrl,
            'cartCount' => $cartUrl === null ? 0 : $this->cartCount(),
        ]);
    }

    private function cartCount(): int
    {
        $cart = $this->request->hasSession() ? $this->cart->find($this->request) : null;
        if (! $cart instanceof Cart) {
            return 0;
        }
        $query = CartItem::query();
        $query->where(Cart::FOREIGN_KEY, $cart->id);

        $count = $query->sum(CartItem::QUANTITY);

        return is_numeric($count) ? (int) $count : 0;
    }

    /**
     * @return list<MenuItem>
     */
    private function menu(Organization $organization): array
    {
        return $this->categories->menu($organization, $this->context->locale(), $this->context->defaultLocale());
    }
}
