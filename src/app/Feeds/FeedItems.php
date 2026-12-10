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

namespace Simplysmart\Shop\Feeds;

use Illuminate\Config\Repository;
use Illuminate\Contracts\Routing\UrlGenerator;
use Simplysmart\Polygon\View\RichText;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Catalog\ProductImages;
use Simplysmart\Shop\Http\Controllers\Storefront\CatalogController;
use Simplysmart\Shop\Models\Category;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Models\ProductImage;
use Simplysmart\Shop\Models\ProductTranslation;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Queries\StockAvailability;
use Simplysmart\Shop\Queries\StorefrontCategories;
use Simplysmart\Shop\Queries\StorefrontProducts;
use Simplysmart\Shop\Storefront\Translations;
use Simplysmart\Shop\Storefront\VariantOptions;

/**
 * Oferty feedów produktowych (etap 10d): każdy włączony wariant produktu widocznego na witrynie w języku feedu
 * (bez tłumaczenia — w języku domyślnym): tytuł z nazwą wariantu, opis tekstowy (krótki opis albo opis z Markdown bez
 * znaczników, najwyżej DESCRIPTION_MAX znaków), adres strony produktu z wybranym wariantem, zdjęcia wariantu i produktu
 * (bezwzględne adresy), dostępność ze stanu bez rezerwacji i bufora (Queries\StockAvailability), ceny, EAN, marka
 * (`shop.feeds.brand`, inaczej nazwa organizacji) i ścieżka kategorii głównej.
 */
final readonly class FeedItems
{
    public const int DESCRIPTION_MAX = 5000;

    public const int IMAGE_WIDTH = 800;

    public const int MAX_IMAGES = 10;

    public function __construct(
        private StorefrontProducts $products,
        private StorefrontCategories $categories,
        private StockAvailability $availability,
        private ProductImages $images,
        private UrlGenerator $urls,
        private Repository $config,
    ) {}

    /**
     * @return list<FeedItem>
     */
    public function for(Organization $organization, string $locale, string $defaultLocale): array
    {
        $brand = $this->config->get('shop.feeds.brand');
        $brand = is_string($brand) && $brand !== '' ? $brand : $organization->name;
        $paths = [];
        $items = [];
        foreach ($this->products->catalog($organization)->chunk(StorefrontProducts::CATALOG_CHUNK) as $chunk) {
            $variantIds = [];
            foreach ($chunk as $product) {
                foreach ($product->variants as $variant) {
                    $variantIds[] = $variant->id;
                }
            }
            $available = $this->availability->forVariants($variantIds);
            foreach ($chunk as $product) {
                $translation = Translations::pick($product->translations, $locale, $defaultLocale);
                if (! $translation instanceof ProductTranslation) {
                    continue;
                }
                $category = $product->category;
                $path = $category instanceof Category ? ($paths[$category->id] ??= $this->path($organization, $category, $locale, $defaultLocale)) : [];
                foreach ($product->variants as $variant) {
                    $items[] = $this->item($product, $variant, $translation, $available[$variant->id] ?? 0, $brand, $path);
                }
            }
        }

        return $items;
    }

    /**
     * @param list<string> $path
     */
    private function item(Product $product, Variant $variant, ProductTranslation $translation, int $available, string $brand, array $path): FeedItem
    {
        $several = $product->variants->count() > 1;
        $link = $this->urls->route(CatalogController::PRODUCT, ['slug' => $translation->slug] + ($several ? [VariantOptions::QUERY => $variant->token] : []));
        $images = array_values($product->images
            ->sortBy(static fn(ProductImage $image): int => $image->variant_id === $variant->id ? 0 : ($image->variant_id === null ? 1 : 2))
            ->filter(static fn(ProductImage $image): bool => $image->variant_id === null || $image->variant_id === $variant->id)
            ->take(self::MAX_IMAGES)
            ->map(fn(ProductImage $image): string => $this->absolute($this->images->url($image, self::IMAGE_WIDTH)))
            ->all());
        $description = $translation->short_description ?? trim(html_entity_decode(strip_tags(RichText::html((string) $translation->description)), ENT_QUOTES | ENT_HTML5));

        return new FeedItem(
            $variant->sku,
            $product->token,
            $several && $variant->featureValues->isNotEmpty() ? $translation->name . ' ' . $variant->name : $translation->name,
            mb_substr($description !== '' ? $description : $translation->name, 0, self::DESCRIPTION_MAX),
            $link,
            $images,
            match (true) {
                $available > 0 => FeedAvailability::InStock,
                $variant->allow_backorder => FeedAvailability::Backorder,
                default => FeedAvailability::OutOfStock,
            },
            $variant->compare_at_price ?? $variant->price,
            $variant->compare_at_price === null ? null : $variant->price,
            $variant->ean,
            $brand,
            $path,
            $variant->weight,
        );
    }

    /**
     * @return list<string>
     */
    private function path(Organization $organization, Category $category, string $locale, string $defaultLocale): array
    {
        return array_map(fn(Category $item): string => $this->categories->name($item, $locale, $defaultLocale), $this->categories->trail($organization, $category, $locale, $defaultLocale));
    }

    private function absolute(string $url): string
    {
        return str_starts_with($url, 'http://') || str_starts_with($url, 'https://') ? $url : $this->urls->to($url);
    }
}
