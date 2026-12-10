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

namespace Simplysmart\Shop\Models\Relations;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Simplysmart\Shop\Models\FooterColumn;

/**
 * Kolumna stopki rekordu (kolumna `footer_column_id`).
 */
trait BelongsToFooterColumn
{
    /**
     * @return BelongsTo<FooterColumn, $this>
     */
    public function column(): BelongsTo
    {
        return $this->belongsTo(FooterColumn::class, FooterColumn::FOREIGN_KEY);
    }
}
