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
use Simplysmart\Shop\Catalog\CatalogSettings;
use Simplysmart\Shop\Customers\CountryOptions;
use Simplysmart\Shop\Enums\ShippingCarrier;
use Simplysmart\Shop\Http\Requests\Admin\ShippingMethodRequest;
use Simplysmart\Shop\Models\ShippingMethod;
use Simplysmart\Shop\Shipping\ShippingMethodManagement;
use Simplysmart\Shop\Support\AdminContext;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sekcja „Metody dostawy” panelu (`sales.configure`): metody organizacji z przewoźnikiem, cenami per kraj i waga,
 * pobraniem i progiem darmowej dostawy; dodanie, zmiana i usunięcie (Shipping\ShippingMethodManagement).
 */
final readonly class ShippingMethodController
{
    public const string INDEX = 'shipping.methods.index';

    /** Puste wiersze cen dokładane do formularza. */
    public const int EMPTY_RATE_ROWS = 3;

    public function __construct(
        private AdminContext $context,
        private ShippingMethodManagement $methods,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function index(CountryOptions $countries, CatalogSettings $catalog): View
    {
        return $this->views->make('shop::admin.shipping.methods', [
            'methods' => $this->methods->all($this->context->organization()),
            'carriers' => ShippingCarrier::cases(),
            'countries' => $countries->all(),
            'locales' => $catalog->locales(),
        ]);
    }

    public function store(ShippingMethodRequest $request): RedirectResponse
    {
        $method = (new ShippingMethod())->forceFill([Organization::FOREIGN_KEY => $this->context->organization()->id]);
        $this->methods->save($method, $request->toShippingMethodData());

        return $this->back(text('shop::admin.shipping.created', ['name' => $method->name]));
    }

    public function update(ShippingMethodRequest $request, string $method): RedirectResponse
    {
        $record = $this->find($method);
        $this->methods->save($record, $request->toShippingMethodData());

        return $this->back(text('shop::admin.shipping.updated', ['name' => $record->name]));
    }

    public function destroy(string $method): RedirectResponse
    {
        $record = $this->find($method);
        $this->methods->delete($record);

        return $this->back(text('shop::admin.shipping.deleted', ['name' => $record->name]));
    }

    private function find(string $token): ShippingMethod
    {
        return $this->methods->find($this->context->organization(), $token) ?? throw new NotFoundHttpException();
    }

    private function back(string $message): RedirectResponse
    {
        return $this->redirect->route($this->context->route(self::INDEX))->with(StatusMessage::KEY, $message);
    }
}
