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

use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\View\RichText;
use Simplysmart\Shop\Enums\Icon;
use Simplysmart\Shop\Enums\SectionType;
use Simplysmart\Shop\Models\Category;
use Simplysmart\Shop\Models\Page;
use Simplysmart\Shop\Models\PageSection;
use Simplysmart\Shop\Queries\StockAvailability;
use Simplysmart\Shop\Queries\StorefrontCategories;
use Simplysmart\Shop\Queries\StorefrontProducts;

/**
 * Sekcje strony witryny do widoku: tylko włączone, w kolejności, z tekstami w języku witryny (bez nich — w domyślnym).
 * Sekcja, której nie ma czego pokazać, znika: baner i promocja bez nagłówka, kafle i siatka produktów z ukrytą
 * kategorią albo bez pozycji, pasek bez wyróżników, tekst bez treści. Siatka produktów to widoczne produkty kategorii
 * (z podkategoriami) albo całego katalogu w sortowaniu sekcji; kafle — podkategorie kategorii albo kategorie główne.
 * Przycisk siatki i kafli bez własnego adresu prowadzi do kategorii.
 */
final readonly class SectionBlocks
{
    public function __construct(
        private StorefrontCategories $categories,
        private StorefrontProducts $products,
        private ProductCards $cards,
        private StockAvailability $availability,
    ) {}

    /**
     * @return list<SectionBlock>
     */
    public function for(Organization $organization, Page $page, string $locale, string $defaultLocale): array
    {
        $blocks = [];

        foreach ($page->sections as $section) {
            $block = $section->is_active ? $this->block($organization, $section, $locale, $defaultLocale) : null;

            if ($block !== null) {
                $blocks[] = $block;
            }
        }

        return $blocks;
    }

    private function block(Organization $organization, PageSection $section, string $locale, string $defaultLocale): ?SectionBlock
    {
        $heading = $section->text(PageSection::HEADING, $locale, $defaultLocale);
        $body = $section->text(PageSection::BODY, $locale, $defaultLocale);
        $linkLabel = $section->text(PageSection::LINK_LABEL, $locale, $defaultLocale);
        $category = null;

        if ($section->category_id !== null) {
            $category = $this->categories->visibleById($organization, $section->category_id, $locale, $defaultLocale);

            if (! $category instanceof Category && in_array($section->type, [SectionType::CategoryTiles, SectionType::ProductGrid], true)) {
                return null;
            }
        }

        $linkUrl = $section->link_url ?? ($category instanceof Category ? $this->categories->url($category, $locale, $defaultLocale) : null);
        $block = new SectionBlock($section->type, $section->style, $heading, $body, null, $linkLabel, $linkLabel === null ? null : $linkUrl);

        return match ($section->type) {
            SectionType::Hero, SectionType::Promo => $heading === null ? null : $block,
            SectionType::RichText => $heading === null && $body === null ? null : new SectionBlock($section->type, $section->style, $heading, null, $body === null ? null : RichText::html($body)),
            SectionType::CategoryTiles => $this->withTiles($block, $this->categories->children($organization, $category?->id, $locale, $defaultLocale), $section->item_limit),
            SectionType::ProductGrid => $this->withCards($block, $organization, $section, $category, $locale, $defaultLocale),
            SectionType::TrustBar => $this->withItems($block, $section, $locale, $defaultLocale),
        };
    }

    /**
     * @param list<MenuItem> $tiles
     */
    private function withTiles(SectionBlock $block, array $tiles, int $limit): ?SectionBlock
    {
        $tiles = array_slice($tiles, 0, $limit);

        return $tiles === [] ? null : new SectionBlock($block->type, $block->style, $block->heading, $block->body, null, $block->linkLabel, $block->linkUrl, tiles: $tiles);
    }

    private function withCards(SectionBlock $block, Organization $organization, PageSection $section, ?Category $category, string $locale, string $defaultLocale): ?SectionBlock
    {
        $categoryIds = $category instanceof Category ? $this->categories->branchIds($organization, $category, $locale, $defaultLocale) : null;
        $products = $this->products->first($organization, new ProductFilter($categoryIds, sort: $section->product_sort ?? ProductSort::Newest), $section->item_limit);
        $variantIds = [];

        foreach ($products as $product) {
            foreach ($product->variants as $variant) {
                $variantIds[] = $variant->id;
            }
        }

        $available = $this->availability->forVariants($variantIds);
        $cards = [];

        foreach ($products as $product) {
            $card = $this->cards->card($product, $locale, $defaultLocale, $available);

            if ($card !== null) {
                $cards[] = $card;
            }
        }

        return $cards === [] ? null : new SectionBlock($block->type, $block->style, $block->heading, $block->body, null, $block->linkLabel, $block->linkUrl, cards: $cards);
    }

    private function withItems(SectionBlock $block, PageSection $section, string $locale, string $defaultLocale): ?SectionBlock
    {
        $items = [];

        foreach ($section->items ?? [] as $item) {
            $icon = Icon::tryFrom($item['icon']);
            $title = $item['title'][$locale] ?? $item['title'][$defaultLocale] ?? null;

            if ($icon !== null && is_string($title) && $title !== '') {
                $text = $item['text'][$locale] ?? $item['text'][$defaultLocale] ?? null;
                $items[] = ['icon' => $icon, 'title' => $title, 'text' => is_string($text) && $text !== '' ? $text : null];
            }
        }

        return $items === [] ? null : new SectionBlock($block->type, $block->style, $block->heading, $block->body, items: $items);
    }
}
