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
use Simplysmart\Polygon\Models\Relations\BelongsToOrganization;
use Simplysmart\Shop\Models\Relations\HasPageSections;
use Simplysmart\Shop\Models\Relations\HasPageTranslations;

/**
 * Strona witryny organizacji (`shop_pages`): `name` — nazwa robocza panelu, `is_default` — strona główna (jedna
 * w organizacji, na `/`), `is_active` — opublikowana. Tytuł, slug, wstęp i SEO w `shop_page_translations`, treść
 * w sekcjach `shop_page_sections`.
 *
 * @property int $organization_id
 * @property-read \Illuminate\Database\Eloquent\Collection<int, PageTranslation> $translations
 * @property-read \Illuminate\Database\Eloquent\Collection<int, PageSection> $sections
 */
final class Page extends DataModel
{
    use BelongsToOrganization;
    use HasPageSections;
    use HasPageTranslations;

    public const string TABLE = 'shop_pages';

    public const string FOREIGN_KEY = 'page_id';

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_active' => true];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            Organization::FOREIGN_KEY => 'integer',
        ];
    }
}
