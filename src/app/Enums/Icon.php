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
    case Returns = 'arrow-back-up';
    case Secure = 'shield-check';
    case Support = 'headset';
    case Payment = 'credit-card';
    case Gift = 'gift';
    case Discount = 'discount';
    case Star = 'star';
    case Leaf = 'leaf';
    case Category = 'category';
    case Dashboard = 'layout-dashboard';
    case Address = 'map-pin';
    case Company = 'building-store';
    case Phone = 'phone';
    case Edit = 'pencil';
    case Delete = 'trash';
    case Add = 'plus';
    case Device = 'device-desktop';
    case Cart = 'shopping-cart';
    case Orders = 'receipt';
    case Minus = 'minus';

    /** Prefiks zestawu Iconify. */
    public const string SET = 'tabler';

    /**
     * Ikony do wyboru przy wyróżnikach paska sekcji (Enums\SectionType::TrustBar).
     *
     * @return list<self>
     */
    public static function sectionItems(): array
    {
        return [self::Delivery, self::Returns, self::Secure, self::Support, self::Payment, self::Gift, self::Discount, self::Star, self::Leaf];
    }

    /**
     * Etykieta ikony w panelu (`shop::enums.icon.*`).
     */
    public function label(): string
    {
        return text('shop::enums.icon.' . $this->value);
    }
}
