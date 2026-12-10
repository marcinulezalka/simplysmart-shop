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
 * Ikony interfejsu strefy `shop` — Tabler Icons (MIT, `resources/icons/LICENSE-tabler`), wycinek zestawu
 * w `resources/icons/tabler.json`. Nowa ikona: przypadek tutaj, potem `php artisan polygon:icons:subset` z wszystkimi
 * ikonami enuma (komenda zastępuje cały plik). Widoki: `<x-shop::icon :icon="Icon::User" />`.
 */
enum Icon: string
{
    case User = 'user';
    case SignIn = 'login-2';
    case SignOut = 'logout';
    case Mail = 'mail';
    case Send = 'send';
    case Lock = 'lock';
    case Key = 'key';
    case Success = 'circle-check';
    case Error = 'alert-circle';
    case ArrowRight = 'arrow-right';
    case Photo = 'photo';
    case Delivery = 'truck-delivery';
    case Search = 'search';
    case ChevronLeft = 'chevron-left';
    case ChevronRight = 'chevron-right';
    case Info = 'info-circle';
    case Filters = 'adjustments-horizontal';

    /** Prefiks zestawu Iconify. */
    public const string SET = 'tabler';
}
