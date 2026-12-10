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

namespace Simplysmart\Shop\Http\Controllers\Account;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Shop\Customers\CurrentCustomer;
use Simplysmart\Shop\Enums\ReturnReason;
use Simplysmart\Shop\Http\Requests\Storefront\ReturnRequest;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Queries\OrderList;
use Simplysmart\Shop\Returns\OrderReturns;
use Simplysmart\Shop\Returns\ReturnRejected;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Zwrot z panelu klienta (etap 10a): formularz z pozycjami zamówienia (sztuki, które można jeszcze zwrócić), powodem,
 * uwagami i kontem do zwrotu przy pobraniu, oraz zgłoszenie (Returns\OrderReturns). Zamówienia, którego nie można
 * zwrócić, nie ma (404).
 */
final readonly class ReturnController
{
    public const string CREATE = 'shop.orders.returns.create';

    public const string STORE = 'shop.orders.returns.store';

    public function __construct(
        private CurrentCustomer $customer,
        private OrderList $orders,
        private OrderReturns $returns,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function create(string $order): View
    {
        $record = $this->order($order);

        return $this->views->make('shop::account.return', [
            'order' => $record,
            'returnable' => $this->returns->returnable($record),
            'reasons' => ReturnReason::cases(),
            'deadline' => $this->returns->deadline($record),
            'action' => route(self::STORE, ['order' => $record->token]),
        ]);
    }

    /**
     * @throws ValidationException gdy zwrotu nie można zgłosić
     */
    public function store(ReturnRequest $request, string $order): RedirectResponse
    {
        $record = $this->order($order);
        try {
            $return = $this->returns->create($record, $request->toReturnData());
        } catch (ReturnRejected $rejected) {
            throw ValidationException::withMessages([ReturnRequest::QUANTITIES => $rejected->getMessage()]);
        }

        return $this->redirect->route(OrderController::SHOW, ['order' => $record->token])->with(StatusMessage::KEY, text('shop::returns.created', ['number' => $return->name]));
    }

    private function order(string $token): Order
    {
        $record = $this->orders->findForCustomer($this->customer->get(), $token);
        if (! $record instanceof Order || ! $this->returns->canReturn($record)) {
            throw new NotFoundHttpException();
        }

        return $record;
    }
}
