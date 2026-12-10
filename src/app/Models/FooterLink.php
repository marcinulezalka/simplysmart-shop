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

use Simplysmart\Polygon\Models\Concerns\HasI18n;
use Simplysmart\Polygon\Models\DataModel;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\Relations\BelongsToFooterColumn;
use Simplysmart\Shop\Models\Relations\BelongsToPage;

/**
 * Odnośnik kolumny stopki (`shop_footer_links`): etykieta w językach sklepu w `json_i18n`, cel — strona witryny
 * (`page_id`) albo adres (`url`: `/ścieżka` albo `https://…`), kolejność i widoczność.
 *
 * @property int $footer_column_id
 * @property int $organization_id
 * @property int|null $page_id
 * @property string|null $url
 * @property-read Page|null $page
 * @property-read FooterColumn|null $column
 */
final class FooterLink extends DataModel
{
    use BelongsToFooterColumn;
    use BelongsToPage;
    use HasI18n;

    public const string TABLE = 'shop_footer_links';

    public const string URL = 'url';

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_active' => true];

    public function translationFallback(): string
    {
        return $this->name;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            FooterColumn::FOREIGN_KEY => 'integer',
            Organization::FOREIGN_KEY => 'integer',
            Page::FOREIGN_KEY => 'integer',
            self::URL => 'string',
        ];
    }
}
