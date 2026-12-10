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

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Http\Requests\Admin\ShipmentRequest;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\Shipment;
use Simplysmart\Shop\Queries\OrderList;
use Simplysmart\Shop\Shipping\Carriers\CarrierFailed;
use Simplysmart\Shop\Shipping\Shipments;
use Simplysmart\Shop\Support\AdminContext;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Przesyłki na karcie zamówienia panelu (`orders.manage`): nadanie u przewoźnika metody dostawy, odświeżenie stanu
 * i numeru oraz etykieta PDF (Shipping\Shipments). Odmowa przewoźnika wraca jako błąd z jego komunikatem.
 */
final readonly class ShipmentController
{
    public function __construct(
        private AdminContext $context,
        private OrderList $orders,
        private Shipments $shipments,
        private Redirector $redirect,
    ) {}

    /**
     * @throws ValidationException gdy przewoźnik odmówił
     */
    public function store(ShipmentRequest $request, string $order): RedirectResponse
    {
        $record = $this->orders->find($this->context->organization(), $order) ?? throw new NotFoundHttpException();
        try {
            $shipment = $this->shipments->create($record, $request->toParcel());
        } catch (CarrierFailed $exception) {
            throw ValidationException::withMessages(['shipment' => $exception->getMessage()]);
        }

        return $this->back($record, text('shop::admin.shipping.shipped', ['tracking' => $shipment->tracking_number ?? text('shop::admin.shipping.tracking_pending')]));
    }

    /**
     * @throws ValidationException gdy przewoźnik odmówił
     */
    public function refresh(string $shipment): RedirectResponse
    {
        $record = $this->find($shipment);
        try {
            $this->shipments->refresh($record);
        } catch (CarrierFailed $exception) {
            throw ValidationException::withMessages(['shipment' => $exception->getMessage()]);
        }

        return $this->back($record->order ?? throw new NotFoundHttpException(), text('shop::admin.shipping.refreshed', ['status' => $record->status->label()]));
    }

    /**
     * @throws ValidationException gdy etykieta nie jest gotowa
     */
    public function label(string $shipment): Response
    {
        $record = $this->find($shipment);
        try {
            $pdf = $this->shipments->label($record);
        } catch (CarrierFailed $exception) {
            throw ValidationException::withMessages(['shipment' => $exception->getMessage()]);
        }

        return new Response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . str_replace('/', '-', $record->name) . '.pdf"',
        ]);
    }

    private function find(string $token): Shipment
    {
        $query = Shipment::query();
        $query->with('order');
        $query->where(Organization::FOREIGN_KEY, $this->context->organization()->id)->where(ColumnNames::TOKEN, $token);

        return $query->first() ?? throw new NotFoundHttpException();
    }

    private function back(Order $order, string $message): RedirectResponse
    {
        return $this->redirect->route($this->context->route(OrderController::SHOW), ['order' => $order->token])->with(StatusMessage::KEY, $message);
    }
}
