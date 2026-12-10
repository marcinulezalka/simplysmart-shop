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

namespace Simplysmart\Shop\Models;

use Simplysmart\Polygon\Models\DataModel;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Enums\SectionStyle;
use Simplysmart\Shop\Enums\SectionType;
use Simplysmart\Shop\Models\Relations\BelongsToCategory;
use Simplysmart\Shop\Models\Relations\BelongsToPage;
use Simplysmart\Shop\Storefront\ProductSort;

/**
 * Sekcja strony witryny (`shop_page_sections`) w kolejności `sort_order`: rodzaj (Enums\SectionType), wygląd
 * (Enums\SectionStyle), źródło produktów i kafli (kategoria — null: cały katalog albo kategorie główne, liczba pozycji,
 * sortowanie), odnośnik przycisku (`/ścieżka` albo `https://…`), teksty w językach w `content`
 * (`{"pl": {"heading": …, "body": …, "link_label": …}}`) i wyróżniki paska w `items`
 * (`[{"icon": "truck-delivery", "title": {"pl": …}, "text": {"pl": …}}]`). `name` — opis roboczy panelu.
 *
 * @property int $page_id
 * @property int $organization_id
 * @property SectionType $type
 * @property SectionStyle $style
 * @property int|null $category_id
 * @property int $item_limit
 * @property ProductSort|null $product_sort
 * @property string|null $link_url
 * @property array<string, array<string, string>>|null $content
 * @property list<array{icon: string, title: array<string, string>, text: array<string, string>}>|null $items
 * @property-read Page|null $page
 * @property-read Category|null $category
 */
final class PageSection extends DataModel
{
    use BelongsToCategory;
    use BelongsToPage;

    public const string TABLE = 'shop_page_sections';

    public const string TYPE = 'type';

    public const string STYLE = 'style';

    public const string ITEM_LIMIT = 'item_limit';

    public const int DEFAULT_ITEM_LIMIT = 8;

    public const int MAX_ITEM_LIMIT = 24;

    public const string PRODUCT_SORT = 'product_sort';

    public const string LINK_URL = 'link_url';

    public const int LINK_URL_MAX_LENGTH = 500;

    public const string CONTENT = 'content';

    public const string ITEMS = 'items';

    /** Pola tekstów w językach (`content.<język>.<pole>`). */
    public const string HEADING = 'heading';

    public const string BODY = 'body';

    public const string LINK_LABEL = 'link_label';

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_active' => true, self::STYLE => 'brand', self::ITEM_LIMIT => self::DEFAULT_ITEM_LIMIT];

    /**
     * Tekst sekcji w języku witryny, a bez niego w domyślnym (null — pusty w obu).
     */
    public function text(string $field, string $locale, string $defaultLocale): ?string
    {
        $content = $this->content ?? [];

        foreach ([$locale, $defaultLocale] as $candidate) {
            $value = $content[$candidate][$field] ?? null;

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            Page::FOREIGN_KEY => 'integer',
            Organization::FOREIGN_KEY => 'integer',
            self::TYPE => SectionType::class,
            self::STYLE => SectionStyle::class,
            Category::FOREIGN_KEY => 'integer',
            self::ITEM_LIMIT => 'integer',
            self::PRODUCT_SORT => ProductSort::class,
            self::LINK_URL => 'string',
            self::CONTENT => 'array',
            self::ITEMS => 'array',
        ];
    }
}
