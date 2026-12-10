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

use Carbon\CarbonImmutable;
use Simplysmart\Polygon\Models\DataModel;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\Relations\BelongsToOrganization;
use Simplysmart\Shop\Enums\DiscountType;

/**
 * Kod rabatowy organizacji (`shop_discount_codes`): `name` — opis w panelu, `code` — kod wpisywany w koszyku (wielkie
 * litery, unikalny w organizacji), rodzaj z wartością (procent 1–100 albo kwota brutto w groszach; darmowa dostawa bez
 * wartości), minimalna wartość produktów w groszach i okres ważności (granice opcjonalne). Działa, gdy `is_active`.
 * Bez limitu użyć i bez zawężenia do kategorii (decyzja etapu 6). Liczy go Discounts\DiscountCodes.
 *
 * @property int $organization_id
 * @property string $code
 * @property DiscountType $type
 * @property int $value
 * @property int|null $min_order_value
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 */
final class DiscountCode extends DataModel
{
    use BelongsToOrganization;

    public const string TABLE = 'shop_discount_codes';

    public const string FOREIGN_KEY = 'discount_code_id';

    public const string CODE = 'code';

    public const int CODE_MAX_LENGTH = 32;

    public const string TYPE = 'type';

    /** Procent (1–100) albo kwota brutto w groszach; przy darmowej dostawie 0. */
    public const string VALUE = 'value';

    /** Najmniejsza wartość produktów w koszyku (brutto w groszach); null — bez progu. */
    public const string MIN_ORDER_VALUE = 'min_order_value';

    public const string STARTS_AT = 'starts_at';

    public const string ENDS_AT = 'ends_at';

    public const int MAX_PERCENT = 100;

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_active' => true, self::VALUE => 0];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            Organization::FOREIGN_KEY => 'integer',
            self::CODE => 'string',
            self::TYPE => DiscountType::class,
            self::VALUE => 'integer',
            self::MIN_ORDER_VALUE => 'integer',
            self::STARTS_AT => 'immutable_datetime',
            self::ENDS_AT => 'immutable_datetime',
        ];
    }
}
