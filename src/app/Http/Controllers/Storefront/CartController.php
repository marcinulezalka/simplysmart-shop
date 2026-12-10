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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Cart\CartSummaries;
use Simplysmart\Shop\Cart\CurrentCart;
use Simplysmart\Shop\Cart\ShoppingCart;
use Simplysmart\Shop\Discounts\DiscountCodes;
use Simplysmart\Shop\Http\Requests\Storefront\CartCodeRequest;
use Simplysmart\Shop\Http\Requests\Storefront\CartItemRequest;
use Simplysmart\Shop\Inventory\InsufficientStock;
use Simplysmart\Shop\Models\Cart;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Storefront\StorefrontContext;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Koszyk na witrynie (`routes/root.php`): podgląd (każda wizyta odnawia rezerwacje i poprawia ilości, których już nie
 * ma), dodanie wariantu ze strony produktu, zmiana ilości, usunięcie pozycji, wpisanie i usunięcie kodu rabatowego.
 * Ilość ponad dostępną wraca z błędem pola i liczbą dostępnych sztuk.
 */
final readonly class CartController
{
    public const string SHOW = 'shop.storefront.cart';

    public const string ADD = 'shop.storefront.cart.add';

    public const string UPDATE = 'shop.storefront.cart.update';

    public const string REMOVE = 'shop.storefront.cart.remove';

    public const string CODE = 'shop.storefront.cart.code';

    public const string CODE_REMOVE = 'shop.storefront.cart.code.remove';

    public function __construct(
        private StorefrontContext $context,
        private CurrentCart $current,
        private ShoppingCart $carts,
        private CartSummaries $summaries,
        private DiscountCodes $codes,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function show(Request $request): View
    {
        $cart = $this->current->find($request);
        $changed = $cart instanceof Cart ? $this->carts->refresh($cart) : 0;

        return $this->views->make('shop::storefront.cart', [
            'summary' => $this->summaries->for($cart),
            'changed' => $changed > 0,
        ]);
    }

    /**
     * @throws ValidationException gdy dostępnych sztuk jest za mało
     */
    public function add(CartItemRequest $request): RedirectResponse
    {
        $variant = $this->variant($request->variantToken());
        $cart = $this->current->findOrCreate($request);
        $this->reserve(fn() => $this->carts->add($cart, $variant, $request->quantity()));

        return $this->redirect->route(self::SHOW)->with(StatusMessage::KEY, text('shop::cart.added'));
    }

    /**
     * @throws ValidationException gdy dostępnych sztuk jest za mało
     */
    public function update(CartItemRequest $request, string $variant): RedirectResponse
    {
        $cart = $this->cart($request);
        $this->reserve(fn() => $this->carts->set($cart, $this->variant($variant, false), $request->quantity()));

        return $this->redirect->route(self::SHOW)->with(StatusMessage::KEY, text('shop::cart.updated'));
    }

    public function remove(Request $request, string $variant): RedirectResponse
    {
        $this->carts->remove($this->cart($request), $this->variant($variant, false));

        return $this->redirect->route(self::SHOW)->with(StatusMessage::KEY, text('shop::cart.removed'));
    }

    /**
     * @throws ValidationException gdy kodu nie ma w sklepie
     */
    public function applyCode(CartCodeRequest $request): RedirectResponse
    {
        $cart = $this->cart($request);
        $code = $this->codes->byCode($this->context->organization(), $request->code());
        if ($code === null) {
            throw ValidationException::withMessages([CartCodeRequest::CODE => text('shop::cart.code_unknown')]);
        }
        $this->carts->applyCode($cart, $code);

        return $this->redirect->route(self::SHOW)->with(StatusMessage::KEY, text('shop::cart.code_applied', ['code' => $code->code]));
    }

    public function removeCode(Request $request): RedirectResponse
    {
        $this->carts->applyCode($this->cart($request), null);

        return $this->redirect->route(self::SHOW)->with(StatusMessage::KEY, text('shop::cart.code_removed'));
    }

    /**
     * @param \Closure(): void $change
     *
     * @throws ValidationException gdy dostępnych sztuk jest za mało
     */
    private function reserve(\Closure $change): void
    {
        try {
            $change();
        } catch (InsufficientStock $exception) {
            throw ValidationException::withMessages([CartItemRequest::QUANTITY => $exception->available > 0
                ? text('shop::cart.insufficient', ['count' => local_number($exception->available)])
                : text('shop::cart.unavailable')]);
        }
    }

    private function cart(Request $request): Cart
    {
        return $this->current->find($request) ?? throw new NotFoundHttpException();
    }

    /**
     * Wariant organizacji witryny po tokenie; $purchasable — tylko taki, który można dziś kupić (przy dodaniu).
     */
    private function variant(string $token, bool $purchasable = true): Variant
    {
        $query = Variant::query();
        $query->with('product');
        $query->where(Organization::FOREIGN_KEY, $this->context->organization()->id)->where(ColumnNames::TOKEN, $token);
        $variant = $query->first();
        if (! $variant instanceof Variant || ($purchasable && ! ShoppingCart::purchasable($variant))) {
            throw new NotFoundHttpException();
        }

        return $variant;
    }
}
