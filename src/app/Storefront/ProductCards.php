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

use Illuminate\Contracts\Routing\UrlGenerator;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Shop\Catalog\ProductImages;
use Simplysmart\Shop\Http\Controllers\Storefront\CatalogController;
use Simplysmart\Shop\Models\CatalogColumns;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Models\ProductTranslation;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Support\Money;

/**
 * Karty produktów witryny z kartotek (z załadowanymi treścią, włączonymi wariantami i galerią): nazwa w języku
 * witryny, cena najtańszego wariantu (z „od”, gdy warianty mają różne ceny), cena przed obniżką i odznaka rabatu
 * w procentach, okładka (pierwsze zdjęcie galerii). Cena i rabat pochodzą z najtańszego wariantu, który można kupić;
 * produkt bez takiego wariantu dostaje odznakę „Niedostępny”.
 */
final readonly class ProductCards
{
    /** Szerokość okładki karty (najmniejszy plik nie węższy). */
    public const int IMAGE_WIDTH = 800;

    public function __construct(
        private UrlGenerator $urls,
        private ProductImages $images,
    ) {}

    /**
     * @param array<int, int> $available id wariantu → dostępne sztuki (Queries\StockAvailability::forVariants)
     */
    public function card(Product $product, string $locale, string $defaultLocale, array $available = []): ?ProductCard
    {
        $translation = Translations::pick($product->translations, $locale, $defaultLocale);
        $variants = $product->variants->sortBy([[CatalogColumns::PRICE, 'asc'], [ColumnNames::ID, 'asc']]);
        $buyable = $variants->filter(static fn(Variant $variant): bool => self::buyable($variant, $available));
        $cheapest = $buyable->first() ?? $variants->first();

        if (! $translation instanceof ProductTranslation || ! $cheapest instanceof Variant) {
            return null;
        }

        $price = Money::display($cheapest->price);
        $cover = $product->images->first();

        return new ProductCard(
            $translation->name,
            $this->urls->route(CatalogController::PRODUCT, ['slug' => $translation->slug]),
            $product->variants->pluck(CatalogColumns::PRICE)->unique()->count() > 1 ? text('shop::storefront.from_price', ['price' => $price]) : $price,
            $cheapest->compare_at_price === null ? null : Money::display($cheapest->compare_at_price),
            $buyable->isEmpty() ? text('shop::storefront.availability.unavailable') : self::discountBadge($cheapest),
            $cover === null ? null : $this->images->url($cover, self::IMAGE_WIDTH),
            $cover === null ? null : ($cover->translatedName($locale) !== '' ? $cover->translatedName($locale) : $translation->name),
        );
    }

    /**
     * Wariant można kupić: sprzedaje się bez stanu albo ma dostępne sztuki.
     *
     * @param array<int, int> $available
     */
    public static function buyable(Variant $variant, array $available): bool
    {
        return $variant->allow_backorder || ($available[$variant->id] ?? 0) > 0;
    }

    /**
     * Odznaka rabatu („-20%”) wariantu z ceną przed obniżką.
     */
    public static function discountBadge(Variant $variant): ?string
    {
        if ($variant->compare_at_price === null || $variant->compare_at_price <= $variant->price) {
            return null;
        }

        return '-' . (int) round((1 - $variant->price / $variant->compare_at_price) * 100) . '%';
    }
}
