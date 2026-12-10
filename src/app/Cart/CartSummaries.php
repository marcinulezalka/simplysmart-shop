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

use Illuminate\Contracts\Routing\UrlGenerator;
use Simplysmart\Shop\Catalog\ProductImages;
use Simplysmart\Shop\Discounts\DiscountCodes;
use Simplysmart\Shop\Http\Controllers\Storefront\CatalogController;
use Simplysmart\Shop\Models\Cart;
use Simplysmart\Shop\Models\DiscountCode;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Models\ProductImage;
use Simplysmart\Shop\Models\ProductTranslation;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Storefront\StorefrontContext;
use Simplysmart\Shop\Storefront\Translations;

/**
 * Buduje Cart\CartSummary z koszyka: nazwy w języku witryny, miniatura (zdjęcie wariantu, a bez niego produktu),
 * bieżące ceny wariantów i wynik kodu rabatowego (Discounts\DiscountCodes). Pozycje bez tłumaczenia albo wycofane
 * pomija — refresh() koszyka usuwa je przy najbliższej wizycie.
 */
final readonly class CartSummaries
{
    public const int IMAGE_WIDTH = 400;

    public function __construct(
        private ShoppingCart $carts,
        private DiscountCodes $codes,
        private StorefrontContext $context,
        private ProductImages $images,
        private UrlGenerator $urls,
    ) {}

    public function for(?Cart $cart): CartSummary
    {
        if ($cart === null) {
            return CartSummary::empty();
        }
        $locale = $this->context->locale();
        $default = $this->context->defaultLocale();
        $items = $this->carts->items($cart);
        $lines = [];
        foreach ($items as $item) {
            $variant = $item->variant;
            $product = $variant?->product;
            if (! $variant instanceof Variant || ! $product instanceof Product || ! ShoppingCart::purchasable($variant)) {
                continue;
            }
            $product->loadMissing(['translations', 'images']);
            $variant->loadMissing('featureValues');
            $translation = Translations::pick($product->translations, $locale, $default);
            if (! $translation instanceof ProductTranslation) {
                continue;
            }
            $image = $product->images->first(static fn(ProductImage $image): bool => $image->variant_id === $variant->id)
                ?? $product->images->first(static fn(ProductImage $image): bool => $image->variant_id === null);
            $lines[] = new CartLine(
                $variant,
                $translation->name,
                $variant->featureValues->isEmpty() ? null : $variant->name,
                $this->urls->route(CatalogController::PRODUCT, ['slug' => $translation->slug]),
                $image instanceof ProductImage ? $this->images->url($image, self::IMAGE_WIDTH) : null,
                $variant->price,
                $item->quantity,
            );
        }
        $code = $cart->discount_code_id === null ? null : $cart->discountCode;
        $subtotal = array_sum(array_map(static fn(CartLine $line): int => $line->total(), $lines));

        return new CartSummary($cart, $lines, $code instanceof DiscountCode ? $this->codes->apply($code, $subtotal) : null);
    }
}
