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
use Simplysmart\Shop\Models\Relations\BelongsToCategory;

/**
 * Treść kategorii w jednym języku (`shop_category_translations`): `name` — nazwa na witrynie, slug unikalny
 * w organizacji i języku (stąd zdublowane `organization_id`), opis i SEO.
 *
 * @property int $category_id
 * @property int $organization_id
 * @property string $locale
 * @property string $slug
 * @property string|null $description
 * @property string|null $seo_title
 * @property string|null $seo_description
 */
final class CategoryTranslation extends DataModel
{
    use BelongsToCategory;

    public const string TABLE = 'shop_category_translations';

    protected $table = self::TABLE;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            Category::FOREIGN_KEY => 'integer',
            Organization::FOREIGN_KEY => 'integer',
            CatalogColumns::LOCALE => 'string',
            CatalogColumns::SLUG => 'string',
            CatalogColumns::DESCRIPTION => 'string',
            CatalogColumns::SEO_TITLE => 'string',
            CatalogColumns::SEO_DESCRIPTION => 'string',
        ];
    }
}
