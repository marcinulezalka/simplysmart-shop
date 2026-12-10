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
use Simplysmart\Polygon\Models\Relations\BelongsToOrganization;
use Simplysmart\Shop\Models\Relations\HasFooterLinks;

/**
 * Kolumna stopki witryny (`shop_footer_columns`): nagłówek w językach sklepu w `json_i18n`, `name` — nazwa
 * robocza (z języka domyślnego), kolejność i widoczność. Odnośniki: `shop_footer_links`.
 *
 * @property int $organization_id
 * @property-read \Illuminate\Database\Eloquent\Collection<int, FooterLink> $links
 */
final class FooterColumn extends DataModel
{
    use BelongsToOrganization;
    use HasFooterLinks;
    use HasI18n;

    public const string TABLE = 'shop_footer_columns';

    public const string FOREIGN_KEY = 'footer_column_id';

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
            Organization::FOREIGN_KEY => 'integer',
        ];
    }
}
