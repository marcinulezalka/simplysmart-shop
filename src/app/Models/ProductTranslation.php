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
use Simplysmart\Shop\Models\Relations\BelongsToProduct;

/**
 * Treść produktu w jednym języku (`shop_product_translations`): `name` — nazwa na witrynie, slug unikalny w organizacji
 * i języku (stąd zdublowane `organization_id`), krótki opis (lista, karta), opis (strona produktu, Markdown z edytora
 * polygonu `<x-polygon::rich-text>`, na witrynie przez View\RichText) i SEO.
 *
 * @property int $product_id
 * @property int $organization_id
 * @property string $locale
 * @property string $slug
 * @property string|null $short_description
 * @property string|null $description
 * @property string|null $seo_title
 * @property string|null $seo_description
 */
final class ProductTranslation extends DataModel
{
    use BelongsToProduct;

    public const string TABLE = 'shop_product_translations';

    public const string SHORT_DESCRIPTION = 'short_description';

    public const int SHORT_DESCRIPTION_MAX_LENGTH = 500;

    protected $table = self::TABLE;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            Product::FOREIGN_KEY => 'integer',
            Organization::FOREIGN_KEY => 'integer',
            CatalogColumns::LOCALE => 'string',
            CatalogColumns::SLUG => 'string',
            self::SHORT_DESCRIPTION => 'string',
            CatalogColumns::DESCRIPTION => 'string',
            CatalogColumns::SEO_TITLE => 'string',
            CatalogColumns::SEO_DESCRIPTION => 'string',
        ];
    }
}
