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
use Illuminate\Support\Collection;
use Simplysmart\Shop\Http\Controllers\Storefront\CatalogController;
use Simplysmart\Shop\Models\Feature;
use Simplysmart\Shop\Models\FeatureValue;
use Simplysmart\Shop\Models\Variant;

/**
 * Wybór wariantu na stronie produktu bez JavaScriptu: każda wartość cechy rozróżniającej to odnośnik do wariantu,
 * który ją ma i zgadza się z wybranym w jak największej liczbie pozostałych wartości (`?wariant=<token>`).
 */
final readonly class VariantOptions
{
    public const string QUERY = 'wariant';

    public function __construct(private UrlGenerator $urls) {}

    /**
     * @param Collection<int, Variant> $variants włączone warianty z `featureValues.feature`
     * @param array<int, int> $available id wariantu → dostępne sztuki
     * @return list<VariantAxis>
     */
    public function axes(Collection $variants, Variant $selected, string $slug, string $locale, array $available = []): array
    {
        $values = $variants->flatMap(static fn(Variant $variant) => $variant->featureValues)->unique('id');
        $selectedIds = self::ids($selected);
        $axes = [];

        foreach ($values->groupBy('feature_id') as $featureValues) {
            $feature = $featureValues->first()?->feature;

            if (! $feature instanceof Feature) {
                continue;
            }

            $options = [];

            foreach ($featureValues->sortBy([['sort_order', 'asc'], ['name', 'asc']]) as $value) {
                $target = $this->closest($variants, $value, $selectedIds);
                $options[] = new VariantOption(
                    $value->translatedName($locale),
                    $value->color,
                    $this->urls->route(CatalogController::PRODUCT, ['slug' => $slug, self::QUERY => $target->token]),
                    in_array($value->id, $selectedIds, true),
                    ProductCards::buyable($target, $available),
                );
            }

            $axes[] = new VariantAxis($feature->translatedName($locale), $options);
        }

        return $axes;
    }

    /**
     * @param Collection<int, Variant> $variants
     * @param list<int> $selectedIds
     */
    private function closest(Collection $variants, FeatureValue $value, array $selectedIds): Variant
    {
        $candidates = $variants->filter(static fn(Variant $variant): bool => $variant->featureValues->contains('id', $value->id));

        return $candidates->sortByDesc(static fn(Variant $variant): int => count(array_intersect(self::ids($variant), $selectedIds)))->first()
            ?? throw new \LogicException('Wartość cechy bez wariantu.');
    }

    /**
     * @return list<int>
     */
    private static function ids(Variant $variant): array
    {
        return array_values($variant->featureValues->map(static fn(FeatureValue $value): int => $value->id)->all());
    }
}
