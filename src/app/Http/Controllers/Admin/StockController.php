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
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Shop\Enums\ShopAdminPermission;
use Simplysmart\Shop\Enums\StockMovementType;
use Simplysmart\Shop\Http\Requests\Admin\StockMovementRequest;
use Simplysmart\Shop\Http\Requests\Admin\StockTransferRequest;
use Simplysmart\Shop\Inventory\InsufficientStock;
use Simplysmart\Shop\Inventory\StockMovements;
use Simplysmart\Shop\Inventory\Warehouses;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Models\Warehouse;
use Simplysmart\Shop\Queries\StockAvailability;
use Simplysmart\Shop\Queries\StockList;
use Simplysmart\Shop\Support\AdminContext;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sekcja „Stany” panelu (`inventory.view`): warianty organizacji ze stanem w każdym magazynie, rezerwacjami
 * i dostępnością, a w karcie wariantu dziennik ruchów; z `inventory.manage` ruch (przyjęcie, wydanie, korekta)
 * i przesunięcie między magazynami (Inventory\StockMovements — za mało towaru wraca jako błąd ilości).
 */
final readonly class StockController
{
    public const string INDEX = 'inventory.stock.index';

    public const string SHOW = 'inventory.stock.show';

    public const string SEARCH = 'q';

    public function __construct(
        private AdminContext $context,
        private StockList $stock,
        private Warehouses $warehouses,
        private StockAvailability $availability,
        private StockMovements $movements,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function index(Request $request): View
    {
        $organization = $this->context->organization();
        $search = RequestInput::text($request, self::SEARCH);
        $variants = $this->stock->page($organization, $search);
        $ids = array_values(array_map(static fn(Variant $variant): int => $variant->id, $variants->items()));

        return $this->views->make('shop::admin.inventory.stock', [
            'variants' => $variants,
            'search' => $search,
            'warehouses' => $this->warehouses->all($organization),
            'levels' => $this->stock->levels($ids),
            'reserved' => $this->availability->reserved($ids),
            'safety' => $this->availability->safetyStock($ids),
            'available' => $this->availability->forVariants($ids),
        ]);
    }

    public function show(string $variant): View
    {
        $record = $this->find($variant);

        return $this->views->make('shop::admin.inventory.variant', [
            'variant' => $record,
            'warehouses' => $this->warehouses->all($this->context->organization()),
            'levels' => $this->stock->levels([$record->id])[$record->id] ?? [],
            'reserved' => $this->availability->reserved([$record->id])[$record->id],
            'safety' => $this->availability->safetyStock([$record->id])[$record->id],
            'available' => $this->availability->available($record),
            'movements' => $this->stock->movements($record),
            'types' => StockMovementType::manual(),
            'canManage' => $this->context->can(ShopAdminPermission::InventoryManage),
        ]);
    }

    /**
     * @throws ValidationException gdy magazynu nie ma w organizacji albo towaru jest za mało
     */
    public function storeMovement(StockMovementRequest $request, string $variant): RedirectResponse
    {
        $record = $this->find($variant);
        $warehouse = $this->warehouse($request, StockMovementRequest::WAREHOUSE);

        try {
            $this->movements->record($warehouse, $record, $request->type(), $request->quantity(), $request->reference(), $request->note());
        } catch (InsufficientStock $exception) {
            throw $this->insufficient($exception);
        }

        return $this->back($record, text('shop::admin.stock.recorded', ['type' => $request->type()->label(), 'sku' => $record->sku]));
    }

    /**
     * @throws ValidationException gdy magazynu nie ma w organizacji albo w źródłowym jest za mało towaru
     */
    public function transfer(StockTransferRequest $request, string $variant): RedirectResponse
    {
        $record = $this->find($variant);
        $from = $this->warehouse($request, StockTransferRequest::FROM);
        $to = $this->warehouse($request, StockTransferRequest::TO);

        try {
            $this->movements->transfer($from, $to, $record, $request->quantity(), $request->reference(), $request->note());
        } catch (InsufficientStock $exception) {
            throw $this->insufficient($exception);
        }

        return $this->back($record, text('shop::admin.stock.transferred', ['sku' => $record->sku, 'from' => $from->name, 'to' => $to->name]));
    }

    private function find(string $token): Variant
    {
        return $this->stock->findVariant($this->context->organization(), $token) ?? throw new NotFoundHttpException();
    }

    /**
     * @throws ValidationException
     */
    private function warehouse(StockMovementRequest $request, string $field): Warehouse
    {
        return $this->warehouses->find($this->context->organization(), RequestInput::required($request, $field))
            ?? throw ValidationException::withMessages([$field => text('shop::admin.stock.warehouse_missing')]);
    }

    private function insufficient(InsufficientStock $exception): ValidationException
    {
        return ValidationException::withMessages([StockMovementRequest::QUANTITY => text('shop::admin.stock.insufficient', ['available' => local_number($exception->available)])]);
    }

    private function back(Variant $variant, string $message): RedirectResponse
    {
        return $this->redirect->route($this->context->route(self::SHOW), ['variant' => $variant->token])->with(StatusMessage::KEY, $message);
    }
}
