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

namespace Simplysmart\Shop\Enums;

/**
 * Wygląd sekcji (baner, promocja): zielone tło marki, ciemne tło tuszu albo jasne tło. Etykiety:
 * `shop::enums.section_style.*`.
 */
enum SectionStyle: string
{
    case Brand = 'brand';
    case Dark = 'dark';
    case Light = 'light';

    public function label(): string
    {
        return text('shop::enums.section_style.' . $this->value);
    }
}
