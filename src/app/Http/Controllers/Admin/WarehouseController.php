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

namespace Simplysmart\Shop\Http\Controllers\Admin;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Enums\ShopAdminPermission;
use Simplysmart\Shop\Http\Requests\Admin\WarehouseRequest;
use Simplysmart\Shop\Inventory\Warehouses;
use Simplysmart\Shop\Models\Warehouse;
use Simplysmart\Shop\Support\AdminContext;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sekcja „Magazyny” panelu (`inventory.view`): magazyny bieżącej organizacji (domyślny tworzy się przy pierwszym
 * wejściu), a z `inventory.manage` dodanie, zmiana i usunięcie pustego magazynu (Inventory\Warehouses).
 */
final readonly class WarehouseController
{
    public const string INDEX = 'inventory.warehouses.index';

    public function __construct(
        private AdminContext $context,
        private Warehouses $warehouses,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function index(): View
    {
        return $this->views->make('shop::admin.inventory.warehouses', [
            'warehouses' => $this->warehouses->all($this->context->organization()),
            'canManage' => $this->context->can(ShopAdminPermission::InventoryManage),
        ]);
    }

    public function store(WarehouseRequest $request): RedirectResponse
    {
        $warehouse = (new Warehouse())->forceFill([Organization::FOREIGN_KEY => $this->context->organization()->id]);
        $this->warehouses->save($warehouse, $request->toWarehouseData());

        return $this->back(text('shop::admin.warehouses.created', ['name' => $warehouse->name]));
    }

    public function update(WarehouseRequest $request, string $warehouse): RedirectResponse
    {
        $record = $this->find($warehouse);
        $this->warehouses->save($record, $request->toWarehouseData());

        return $this->back(text('shop::admin.warehouses.updated', ['name' => $record->name]));
    }

    public function destroy(string $warehouse): RedirectResponse
    {
        $record = $this->find($warehouse);
        $this->warehouses->delete($record);

        return $this->back(text('shop::admin.warehouses.deleted', ['name' => $record->name]));
    }

    private function find(string $token): Warehouse
    {
        return $this->warehouses->find($this->context->organization(), $token) ?? throw new NotFoundHttpException();
    }

    private function back(string $message): RedirectResponse
    {
        return $this->redirect->route($this->context->route(self::INDEX))->with(StatusMessage::KEY, $message);
    }
}
