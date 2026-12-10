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

namespace Simplysmart\Shop\Queries;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Enums\OrderStatus;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\ShopAccount;

/**
 * Zamówienia do list i kart: zamówienia konta klienta (najnowsze pierwsze), strona panelu (filtr stanu, szukanie po
 * numerze, e-mailu i kupującym) i zamówienie po tokenie z pozycjami — zawsze w granicach konta klienta albo organizacji.
 */
final readonly class OrderList
{
    public const int PER_PAGE = 50;

    public const int CUSTOMER_PER_PAGE = 20;

    /**
     * @return LengthAwarePaginator<int, Order>
     */
    public function forCustomer(ShopAccount $customer): LengthAwarePaginator
    {
        $query = Order::query();
        $query->withCount('items');
        $query->where(ShopAccount::FOREIGN_KEY, $customer->id)->orderByDesc(Order::PLACED_AT)->orderByDesc(ColumnNames::ID);

        return $query->paginate(self::CUSTOMER_PER_PAGE);
    }

    /**
     * Zamówienie klienta po tokenie z pozycjami.
     */
    public function findForCustomer(ShopAccount $customer, string $token): ?Order
    {
        $query = Order::query();
        $query->with(['items', 'shipments', 'invoice', 'returns']);
        $query->where(ShopAccount::FOREIGN_KEY, $customer->id)->where(ColumnNames::TOKEN, $token);

        return $query->first();
    }

    /**
     * @return LengthAwarePaginator<int, Order>
     */
    public function page(Organization $organization, ?OrderStatus $status = null, ?string $search = null): LengthAwarePaginator
    {
        $query = $this->scoped($organization);
        if ($status !== null) {
            $query->where(ColumnNames::STATUS, $status->value);
        }
        if ($search !== null) {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(static function (Builder $query) use ($like): void {
                $query->where(Order::NUMBER, 'like', $like)->orWhere(Order::EMAIL, 'like', $like)->orWhere(ColumnNames::NAME, 'like', $like);
            });
        }

        return $query->paginate(self::PER_PAGE)->withQueryString();
    }

    public function find(Organization $organization, string $token): ?Order
    {
        $query = Order::query();
        $query->with(['items', 'payments', 'shipments', 'invoice']);
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(ColumnNames::TOKEN, $token);

        return $query->first();
    }

    /**
     * @return Builder<Order>
     */
    private function scoped(Organization $organization): Builder
    {
        $query = Order::query();
        $query->withCount('items');
        $query->where(Organization::FOREIGN_KEY, $organization->id)->orderByDesc(Order::PLACED_AT)->orderByDesc(ColumnNames::ID);

        return $query;
    }
}
