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
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Enums\ReturnStatus;
use Simplysmart\Shop\Enums\ShopAdminPermission;
use Simplysmart\Shop\Models\OrderReturn;
use Simplysmart\Shop\Returns\OrderReturns;
use Simplysmart\Shop\Returns\ReturnRejected;
use Simplysmart\Shop\Support\AdminContext;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sekcja „Zwroty” panelu (`orders.view`): zwroty organizacji z filtrem stanu i karta zwrotu z pozycjami i kwotą, a z
 * `orders.manage` — przyjęcie albo odrzucenie (z notatką), przyjęcie towaru i zwrot pieniędzy (Returns\OrderReturns).
 */
final readonly class ReturnController
{
    public const string INDEX = 'returns.index';

    public const string SHOW = 'returns.show';

    public const int PER_PAGE = 50;

    public function __construct(
        private AdminContext $context,
        private OrderReturns $returns,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function index(Request $request): View
    {
        $status = ReturnStatus::tryFrom((string) RequestInput::text($request, 'status'));
        $query = OrderReturn::query();
        $query->with('order');
        $query->where(Organization::FOREIGN_KEY, $this->context->organization()->id)->orderByDesc(OrderReturn::REQUESTED_AT);
        if ($status !== null) {
            $query->where(ColumnNames::STATUS, $status->value);
        }

        return $this->views->make('shop::admin.returns.index', [
            'returns' => $query->paginate(self::PER_PAGE)->withQueryString(),
            'status' => $status,
            'statuses' => ReturnStatus::cases(),
        ]);
    }

    public function show(string $return): View
    {
        return $this->views->make('shop::admin.returns.show', [
            'orderReturn' => $this->find($return),
            'canManage' => $this->context->can(ShopAdminPermission::OrdersManage),
        ]);
    }

    /**
     * @throws ValidationException gdy zmiana stanu jest niedozwolona albo zwrot pieniędzy się nie udał
     */
    public function update(Request $request, string $return): RedirectResponse
    {
        $record = $this->find($return);
        try {
            match (RequestInput::text($request, 'action')) {
                'accept' => $this->returns->accept($record),
                'reject' => $this->returns->reject($record, RequestInput::text($request, OrderReturn::DECISION_NOTE)),
                'receive' => $this->returns->receive($record),
                'refund' => $this->returns->refund($record),
                default => throw new ReturnRejected(text('shop::returns.wrong_status')),
            };
        } catch (ReturnRejected $rejected) {
            throw ValidationException::withMessages(['action' => $rejected->getMessage()]);
        }

        return $this->redirect->route($this->context->route(self::SHOW), ['return' => $record->token])
            ->with(StatusMessage::KEY, text('shop::admin.returns.updated', ['number' => $record->name, 'status' => $record->status->label()]));
    }

    private function find(string $token): OrderReturn
    {
        $query = OrderReturn::query();
        $query->with(['order', 'items.orderItem']);
        $query->where(Organization::FOREIGN_KEY, $this->context->organization()->id)->where(ColumnNames::TOKEN, $token);

        return $query->first() ?? throw new NotFoundHttpException();
    }
}
