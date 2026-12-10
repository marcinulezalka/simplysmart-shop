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
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\View\RichText;
use Simplysmart\Shop\Catalog\ProductImages;
use Simplysmart\Shop\Models\Category;
use Simplysmart\Shop\Models\CategoryTranslation;
use Simplysmart\Shop\Models\Feature;
use Simplysmart\Shop\Models\FeatureValue;
use Simplysmart\Shop\Models\ProductTranslation;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Queries\LowestRecentPrice;
use Simplysmart\Shop\Queries\StorefrontCategories;
use Simplysmart\Shop\Queries\StockAvailability;
use Simplysmart\Shop\Queries\StorefrontProducts;
use Simplysmart\Shop\Storefront\ProductCard;
use Simplysmart\Shop\Storefront\ProductCards;
use Simplysmart\Shop\Storefront\ProductFilter;
use Simplysmart\Shop\Storefront\ProductSort;
use Simplysmart\Shop\Storefront\StorefrontContext;
use Simplysmart\Shop\Storefront\Translations;
use Simplysmart\Shop\Storefront\VariantOptions;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Katalog na witrynie (`routes/root.php`): lista kategorii (z podkategoriami) z filtrami cech i sortowaniem,
 * wyniki wyszukiwania (nazwa, SKU) i strona produktu z wyborem wariantu, galerią, ceną z najniższą ceną z 30 dni
 * przed obniżką (Omnibus), dostępnością (Queries\StockAvailability — domyślnie najtańszy wariant, który można kupić),
 * opisem i cechami. Pokazuje katalog organizacji z `shop.storefront.organization`.
 */
final readonly class CatalogController
{
    public const string CATEGORY = 'shop.storefront.category';

    public const string PRODUCT = 'shop.storefront.product';

    public const string SEARCH = 'shop.storefront.search';

    /** Fraza wyszukiwania. */
    public const string QUERY = 'q';

    /** Wybrane wartości cech filtrowalnych (tokeny). */
    public const string FILTERS = 'f';

    public const string SORT = 'sort';

    public const int QUERY_MAX_LENGTH = 100;

    /** Szerokość zdjęcia głównego produktu (atrybut `src`; `srcset` ma wszystkie). */
    public const int IMAGE_WIDTH = 800;

    public function __construct(
        private StorefrontContext $context,
        private StorefrontCategories $categories,
        private StorefrontProducts $products,
        private ProductCards $cards,
        private StockAvailability $availability,
        private ViewFactory $views,
    ) {}

    public function category(Request $request, string $slug): View
    {
        [$organization, $locale, $default] = $this->scope();
        $category = $this->categories->find($organization, $slug, $locale, $default) ?? throw new NotFoundHttpException();
        $translation = Translations::pick($category->translations, $locale, $default);

        return $this->listing($request, $organization, $this->categories->branchIds($organization, $category, $locale, $default), null, [
            'title' => $this->categories->name($category, $locale, $default),
            'lead' => $translation instanceof CategoryTranslation ? $translation->description : null,
            'seoTitle' => $translation instanceof CategoryTranslation ? $translation->seo_title : null,
            'seoDescription' => $translation instanceof CategoryTranslation ? $translation->seo_description : null,
            'canonical' => $this->categories->url($category, $locale, $default),
            'trail' => $this->trail($organization, $category, $locale, $default),
            'action' => $this->categories->url($category, $locale, $default),
        ]);
    }

    public function search(Request $request): View
    {
        [$organization] = $this->scope();
        $search = RequestInput::text($request, self::QUERY);
        $search = $search === null ? null : Str::limit($search, self::QUERY_MAX_LENGTH, '');

        return $this->listing($request, $organization, null, $search, [
            'title' => $search === null ? text('shop::storefront.search.title') : text('shop::storefront.search.results', ['search' => $search]),
            'lead' => null,
            'seoTitle' => null,
            'seoDescription' => null,
            'canonical' => null,
            'trail' => [],
            'action' => route(self::SEARCH),
        ]);
    }

    public function product(Request $request, string $slug, VariantOptions $options, LowestRecentPrice $lowest, ProductImages $images): View
    {
        [$organization, $locale, $default] = $this->scope();
        $product = $this->products->find($organization, $slug, $locale, $default) ?? throw new NotFoundHttpException();
        $translation = Translations::pick($product->translations, $locale, $default);
        $token = RequestInput::text($request, VariantOptions::QUERY);
        $available = $this->availability->forVariants(array_values($product->variants->map(static fn(Variant $variant): int => $variant->id)->all()));
        $variant = ($token === null ? null : $product->variants->firstWhere(ColumnNames::TOKEN, $token))
            ?? $product->variants->first(static fn(Variant $variant): bool => ProductCards::buyable($variant, $available))
            ?? $product->variants->first();

        if (! $translation instanceof ProductTranslation || ! $variant instanceof Variant) {
            throw new NotFoundHttpException();
        }

        $category = $product->category;
        $trail = $category instanceof Category ? $this->trail($organization, $category, $locale, $default) : [];
        $gallery = $product->images->filter(static fn($image): bool => $image->variant_id === null || $image->variant_id === $variant->id)->values();

        return $this->views->make('shop::storefront.product', [
            'product' => $product,
            'translation' => $translation,
            'variant' => $variant,
            'axes' => $options->axes($product->variants, $variant, $translation->slug, $locale, $available),
            'availability' => match (true) {
                ($available[$variant->id] ?? 0) > 0 => 'available',
                $variant->allow_backorder => 'backorder',
                default => 'unavailable',
            },
            'lowestPrice' => $variant->compare_at_price === null ? null : $lowest->for($variant),
            'badge' => ProductCards::discountBadge($variant),
            'gallery' => $gallery->map(static fn($image): array => [
                'src' => $images->url($image, self::IMAGE_WIDTH),
                'srcset' => $images->srcset($image),
                'alt' => $image->translatedName($locale) !== '' ? $image->translatedName($locale) : $translation->name,
                'width' => $image->width,
                'height' => $image->height,
            ])->all(),
            'features' => $product->featureValues
                ->groupBy(static fn(FeatureValue $value): string => $value->feature instanceof Feature ? $value->feature->translatedName($locale) : '')
                ->map(static fn($values): string => $values->map(static fn(FeatureValue $value): string => $value->translatedName($locale))->implode(', '))
                ->all(),
            'description' => RichText::html((string) $translation->description),
            'trail' => $trail,
            'canonical' => route(self::PRODUCT, ['slug' => $translation->slug]),
            'locale' => $locale,
        ]);
    }

    /**
     * Lista produktów (kategoria albo wyszukiwanie) z filtrami cech, sortowaniem i kartami.
     *
     * @param list<int>|null $categoryIds
     * @param array<string, mixed> $page
     */
    private function listing(Request $request, Organization $organization, ?array $categoryIds, ?string $search, array $page): View
    {
        [, $locale, $default] = $this->scope();
        $sort = ProductSort::tryFrom((string) RequestInput::text($request, self::SORT)) ?? ProductSort::Recommended;
        $scope = new ProductFilter($categoryIds, $search, [], $sort);
        $selected = $this->selectedValues($request, $organization);
        $filter = new ProductFilter($categoryIds, $search, $selected['ids'], $sort);
        $products = $categoryIds === null && $search === null ? null : $this->products->page($organization, $filter, $this->context->perPage());
        $available = $products === null ? [] : $this->availability->forVariants(array_merge(...array_map(
            static fn($product): array => array_values($product->variants->map(static fn(Variant $variant): int => $variant->id)->all()),
            $products->items(),
        )));

        return $this->views->make('shop::storefront.catalog', [
            ...$page,
            'products' => $products,
            'cards' => $products === null ? [] : array_values(array_filter(array_map(fn($product): ?ProductCard => $this->cards->card($product, $locale, $default, $available), $products->items()))),
            'facets' => $products === null ? collect() : $this->products->facets($organization, $scope),
            'selected' => $selected['tokens'],
            'sort' => $sort,
            'sorts' => ProductSort::cases(),
            'search' => $search,
            'locale' => $locale,
        ]);
    }

    /**
     * Wybrane wartości cech filtrowalnych organizacji z parametru `f[]` (obce i nieznane pomija).
     *
     * @return array{ids: array<int, list<int>>, tokens: list<string>}
     */
    private function selectedValues(Request $request, Organization $organization): array
    {
        $tokens = $request->query(self::FILTERS);
        $tokens = is_array($tokens) ? array_values(array_filter($tokens, static fn(mixed $token): bool => is_string($token) && $token !== '')) : [];

        if ($tokens === []) {
            return ['ids' => [], 'tokens' => []];
        }

        $query = FeatureValue::query();
        $query->whereIn(ColumnNames::TOKEN, $tokens);
        $query->whereHas('feature', static fn($feature) => $feature->where(Organization::FOREIGN_KEY, $organization->id)->where(Feature::IS_FILTERABLE, true));
        $ids = [];
        $found = [];

        foreach ($query->get() as $value) {
            $ids[$value->feature_id][] = $value->id;
            $found[] = $value->token;
        }

        return ['ids' => $ids, 'tokens' => $found];
    }

    /**
     * Okruszki kategorii: nazwa i adres od korzenia.
     *
     * @return list<array{name: string, url: string}>
     */
    private function trail(Organization $organization, Category $category, string $locale, string $default): array
    {
        return array_map(fn(Category $item): array => [
            'name' => $this->categories->name($item, $locale, $default),
            'url' => $this->categories->url($item, $locale, $default),
        ], $this->categories->trail($organization, $category, $locale, $default));
    }

    /**
     * @return array{Organization, string, string}
     */
    private function scope(): array
    {
        return [$this->context->organization(), $this->context->locale(), $this->context->defaultLocale()];
    }
}
