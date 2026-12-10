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

namespace Simplysmart\Shop\Cart;

use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\Cart;
use Simplysmart\Shop\Models\ShopAccount;
use Simplysmart\Shop\Providers\ShopServiceProvider;
use Simplysmart\Shop\Storefront\StorefrontContext;

/**
 * Koszyk bieżącego odwiedzającego witrynę: token koszyka w sesji strefy `shop` (witryna działa w grupie middleware
 * strefy), a zalogowany klient dostaje swój ostatni koszyk także w nowej sesji. Koszyk gościa po zalogowaniu przechodzi
 * na konto; koszyk cudzego konta (np. po wylogowaniu) nie jest pokazywany.
 */
final readonly class CurrentCart
{
    public const string SESSION_KEY = 'shop.cart';

    public function __construct(
        private StorefrontContext $context,
        private AuthFactory $auth,
    ) {}

    public function find(Request $request): ?Cart
    {
        $organization = $this->context->organization();
        $customer = $this->customer();
        $token = $request->session()->get(self::SESSION_KEY);
        $cart = is_string($token) ? $this->byToken($organization, $token) : null;

        if ($cart instanceof Cart && $cart->shop_account_id !== null && $cart->shop_account_id !== $customer?->id) {
            $cart = null;
        }
        if ($cart instanceof Cart && $customer !== null && $cart->shop_account_id === null) {
            $cart->forceFill([ShopAccount::FOREIGN_KEY => $customer->id])->save();
        }
        if ($cart === null && $customer !== null) {
            $cart = $this->latestOf($organization, $customer);
        }
        if ($cart === null) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }
        $request->session()->put(self::SESSION_KEY, $cart->token);

        return $cart;
    }

    public function findOrCreate(Request $request): Cart
    {
        $cart = $this->find($request);
        if ($cart instanceof Cart) {
            return $cart;
        }
        $cart = (new Cart())->forceFill([
            Cart::TOKEN => Str::random(Cart::TOKEN_LENGTH),
            Organization::FOREIGN_KEY => $this->context->organization()->id,
            ShopAccount::FOREIGN_KEY => $this->customer()?->id,
        ]);
        $cart->save();
        $request->session()->put(self::SESSION_KEY, $cart->token);

        return $cart;
    }

    public function forget(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }

    public function customer(): ?ShopAccount
    {
        $account = $this->auth->guard(ShopServiceProvider::ZONE)->user();

        return $account instanceof ShopAccount ? $account : null;
    }

    private function byToken(Organization $organization, string $token): ?Cart
    {
        $query = Cart::query();
        $query->where(Cart::TOKEN, $token)->where(Organization::FOREIGN_KEY, $organization->id);

        return $query->first();
    }

    private function latestOf(Organization $organization, ShopAccount $customer): ?Cart
    {
        $query = Cart::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(ShopAccount::FOREIGN_KEY, $customer->id)->latest('updated_at');

        return $query->first();
    }
}
