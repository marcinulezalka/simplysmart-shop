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

namespace Simplysmart\Shop\Discounts;

use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Shop\Enums\DiscountType;
use Simplysmart\Shop\Models\DiscountCode;

/**
 * Zapis kodów rabatowych z panelu: dodanie i zmiana (darmowa dostawa zapisuje wartość 0) oraz usunięcie (miękkie —
 * zamówienia z kodem zachowują jego tekst, a koszyki przestają go liczyć).
 */
final readonly class DiscountCodeManagement
{
    public function save(DiscountCode $code, DiscountCodeData $data): void
    {
        $code->forceFill([
            ColumnNames::NAME => $data->name,
            DiscountCode::CODE => DiscountCodes::normalize($data->code),
            DiscountCode::TYPE => $data->type,
            DiscountCode::VALUE => $data->type === DiscountType::FreeShipping ? 0 : $data->value,
            DiscountCode::MIN_ORDER_VALUE => $data->minOrderValue,
            DiscountCode::STARTS_AT => $data->startsAt,
            DiscountCode::ENDS_AT => $data->endsAt,
            ColumnNames::IS_ACTIVE => $data->active,
        ])->save();
    }

    public function delete(DiscountCode $code): void
    {
        $code->delete();
    }
}
