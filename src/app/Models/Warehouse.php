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

/**
 * Magazyn organizacji (`shop_warehouses`): `name` — nazwa w panelu, `code` — krótki kod unikalny w organizacji,
 * `is_sellable` — stan liczy się do dostępności na witrynie (magazyn zwrotów czy wad — nie), `is_default` — magazyn
 * przyjęć domyślnie wybierany w formularzach (Inventory\Warehouses tworzy go przy pierwszym użyciu).
 *
 * @property int $organization_id
 * @property string $code
 * @property bool $is_sellable
 */
final class Warehouse extends DataModel
{
    use BelongsToOrganization;

    public const string TABLE = 'shop_warehouses';

    public const string FOREIGN_KEY = 'warehouse_id';

    public const string CODE = 'code';

    public const int CODE_MAX_LENGTH = 32;

    public const string IS_SELLABLE = 'is_sellable';

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_active' => true, self::IS_SELLABLE => true];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            Organization::FOREIGN_KEY => 'integer',
            self::CODE => 'string',
            self::IS_SELLABLE => 'boolean',
        ];
    }
}
