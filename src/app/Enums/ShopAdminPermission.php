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
 * Uprawnienia strefy panelu `shop_admin` używane w trasach (pełna lista i przypisania do ról: database/install/shop.json).
 */
enum ShopAdminPermission: string
{
    case OrdersView = 'orders.view';
    case OrdersManage = 'orders.manage';
    case CatalogView = 'catalog.view';
    case CatalogManage = 'catalog.manage';
    case InventoryView = 'inventory.view';
    case InventoryManage = 'inventory.manage';
    case PromotionsManage = 'promotions.manage';
    case WebsiteManage = 'website.manage';
    case CustomersView = 'customers.view';
    case CustomersManage = 'customers.manage';
    case SalesConfigure = 'sales.configure';
    case SettingsManage = 'settings.manage';
}
