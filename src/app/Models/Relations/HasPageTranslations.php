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

use Illuminate\Database\Eloquent\Relations\HasMany;
use Simplysmart\Shop\Models\PageTranslation;
use Simplysmart\Shop\Models\Page;

/**
 * Treść strony w językach sklepu.
 */
trait HasPageTranslations
{
    /**
     * @return HasMany<PageTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(PageTranslation::class, Page::FOREIGN_KEY);
    }
}
