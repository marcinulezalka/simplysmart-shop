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

namespace Simplysmart\Shop\Http\Controllers\Storefront;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Shop\Enums\ReturnReason;
use Simplysmart\Shop\Http\Requests\Storefront\ReturnRequest;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Queries\OrderList;
use Simplysmart\Shop\Returns\OrderReturns;
use Simplysmart\Shop\Returns\ReturnRejected;
use Simplysmart\Shop\Storefront\StorefrontContext;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Zwrot dla gościa (etap 10a) pod podpisanym adresem z e-maila (ważnym do końca terminu zwrotu): ten sam formularz co
 * w panelu klienta, zgłoszenie wraca na formularz z komunikatem.
 */
final readonly class ReturnController
{
    public const string CREATE = 'shop.storefront.returns.create';

    public const string STORE = 'shop.storefront.returns.store';

    public function __construct(
        private StorefrontContext $context,
        private OrderList $orders,
        private OrderReturns $returns,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    /**
     * Podpisany adres formularza zwrotu, ważny do końca terminu zwrotu.
     */
    public static function url(UrlGenerator $urls, OrderReturns $returns, Order $order, string $route = self::CREATE): string
    {
        return $urls->temporarySignedRoute($route, $returns->deadline($order), ['order' => $order->token]);
    }

    public function create(UrlGenerator $urls, string $order): View
    {
        $record = $this->order($order);

        return $this->views->make('shop::storefront.return', [
            'order' => $record,
            'returnable' => $this->returns->returnable($record),
            'reasons' => ReturnReason::cases(),
            'deadline' => $this->returns->deadline($record),
            'action' => self::url($urls, $this->returns, $record, self::STORE),
        ]);
    }

    /**
     * @throws ValidationException gdy zwrotu nie można zgłosić
     */
    public function store(ReturnRequest $request, UrlGenerator $urls, string $order): RedirectResponse
    {
        $record = $this->order($order);
        try {
            $return = $this->returns->create($record, $request->toReturnData());
        } catch (ReturnRejected $rejected) {
            throw ValidationException::withMessages([ReturnRequest::QUANTITIES => $rejected->getMessage()]);
        }
        $back = $this->returns->canReturn($record->refresh()) ? self::url($urls, $this->returns, $record) : route(PageController::HOME);

        return $this->redirect->to($back)->with(StatusMessage::KEY, text('shop::returns.created', ['number' => $return->name]));
    }

    private function order(string $token): Order
    {
        $record = $this->orders->find($this->context->organization(), $token);
        if (! $record instanceof Order || ! $this->returns->canReturn($record, CarbonImmutable::now())) {
            throw new NotFoundHttpException();
        }

        return $record;
    }
}
