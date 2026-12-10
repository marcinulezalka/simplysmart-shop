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
use Simplysmart\Shop\Models\PageSection;
use Simplysmart\Shop\Models\Page;

/**
 * Sekcje strony w kolejności wyświetlania.
 */
trait HasPageSections
{
    /**
     * @return HasMany<PageSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class, Page::FOREIGN_KEY);
    }
}
