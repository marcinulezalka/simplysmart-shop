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
use Simplysmart\Shop\Models\Relations\BelongsToPage;

/**
 * Treść strony witryny w jednym języku (`shop_page_translations`): `name` — tytuł strony, slug unikalny
 * w organizacji i języku (stąd zdublowane `organization_id`), `description` — wstęp pod tytułem, SEO.
 *
 * @property int $page_id
 * @property int $organization_id
 * @property string $locale
 * @property string $slug
 * @property string|null $description
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property-read Page|null $page
 */
final class PageTranslation extends DataModel
{
    use BelongsToPage;

    public const string TABLE = 'shop_page_translations';

    protected $table = self::TABLE;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            Page::FOREIGN_KEY => 'integer',
            Organization::FOREIGN_KEY => 'integer',
            CatalogColumns::LOCALE => 'string',
            CatalogColumns::SLUG => 'string',
            CatalogColumns::DESCRIPTION => 'string',
            CatalogColumns::SEO_TITLE => 'string',
            CatalogColumns::SEO_DESCRIPTION => 'string',
        ];
    }
}
