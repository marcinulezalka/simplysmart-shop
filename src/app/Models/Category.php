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
use Simplysmart\Shop\Models\Relations\HasCategoryProducts;
use Simplysmart\Shop\Models\Relations\HasCategoryTranslations;
use Simplysmart\Shop\Models\Relations\HasChildCategories;

/**
 * Kategoria katalogu (`shop_categories`) w drzewie organizacji (`parent_id`): `name` to nazwa robocza panelu, treść
 * witryny (nazwa, slug, opis, SEO) — w tłumaczeniach `shop_category_translations`, osobno dla każdego języka sklepu.
 *
 * @property int $organization_id
 * @property int|null $parent_id
 * @property-read \Illuminate\Database\Eloquent\Collection<int, CategoryTranslation> $translations
 */
final class Category extends DataModel
{
    use BelongsToOrganization;
    use HasCategoryProducts;
    use HasCategoryTranslations;
    use HasChildCategories;

    public const string TABLE = 'shop_categories';

    public const string FOREIGN_KEY = 'category_id';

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
