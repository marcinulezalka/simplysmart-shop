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

namespace Simplysmart\Shop\Support;

use Simplysmart\Polygon\Icons\IconifyCollection;
use Simplysmart\Shop\Enums\Icon;
use Simplysmart\Shop\Providers\ShopServiceProvider;

/**
 * Ikony interfejsu strefy `shop` składane na serwerze jako SVG (Icons\IconifyCollection polygonu) z lokalnego wycinka
 * `resources/icons/tabler.json` — bez web componentu i bez zapytań do API Iconify. Zestaw wczytuje się raz na proces.
 */
final class ShopIcons
{
    public const string PATH = ShopServiceProvider::ROOT . '/resources/icons/' . Icon::SET . '.json';

    /** Klasa SVG ikony, gdy widok nie poda własnej (rozmiar 1em, kolor tekstu — resources/css/app.css). */
    public const string DEFAULT_CLASS = 'sh-icon';

    private static ?IconifyCollection $collection = null;

    /**
     * Ozdobne SVG ikony (`aria-hidden`) w kolorze tekstu; nazwę czynności niesie etykieta elementu.
     */
    public static function svg(Icon $icon, string $class = self::DEFAULT_CLASS): string
    {
        return self::collection()->svg($icon->value, ['class' => $class, 'aria-hidden' => 'true', 'focusable' => 'false']) ?? '';
    }

    public static function collection(): IconifyCollection
    {
        return self::$collection ??= IconifyCollection::load(self::PATH);
    }
}
