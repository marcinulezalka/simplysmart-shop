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
use Illuminate\Routing\Redirector;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Shop\Catalog\VariantManagement;
use Simplysmart\Shop\Http\Requests\Admin\AdminFormRequest;
use Simplysmart\Shop\Http\Requests\Admin\VariantRequest;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Queries\FeatureList;
use Simplysmart\Shop\Queries\ProductList;
use Simplysmart\Shop\Support\AdminContext;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Warianty w kartotece produktu (`catalog.manage`): dodanie, zmiana (cena przez Catalog\VariantPricing) i usunięcie
 * (nie ostatniego) — Catalog\VariantManagement; po zapisie wraca do kartoteki.
 */
final readonly class VariantController
{
    public function __construct(
        private AdminContext $context,
        private ProductList $products,
        private FeatureList $features,
        private VariantManagement $management,
        private Redirector $redirect,
    ) {}

    public function store(VariantRequest $request, string $product): RedirectResponse
    {
        $record = $this->products->find($this->context->organization(), $product) ?? throw new NotFoundHttpException();
        $variant = $this->management->create($record, $request->toVariantData($this->axisValueIds($request)));

        return $this->back($record, text('shop::admin.products.variant_created', ['name' => $variant->sku]));
    }

    public function update(VariantRequest $request, string $variant): RedirectResponse
    {
        $record = $this->find($variant);
        $this->management->update($record, $request->toVariantData($this->axisValueIds($request)));

        return $this->back($record->product ?? throw new NotFoundHttpException(), text('shop::admin.products.variant_updated', ['name' => $record->sku]));
    }

    public function destroy(string $variant): RedirectResponse
    {
        $record = $this->find($variant);
        $this->management->delete($record);

        return $this->back($record->product ?? throw new NotFoundHttpException(), text('shop::admin.products.variant_deleted', ['name' => $record->sku]));
    }

    /**
     * @return list<int>
     */
    private function axisValueIds(VariantRequest $request): array
    {
        return $this->features->valueIds($this->context->organization(), $request->tokens(AdminFormRequest::VALUES), axis: true);
    }

    private function find(string $token): Variant
    {
        return $this->products->findVariant($this->context->organization(), $token) ?? throw new NotFoundHttpException();
    }

    private function back(Product $product, string $message): RedirectResponse
    {
        return $this->redirect->route($this->context->route(ProductController::EDIT), ['product' => $product->token])->with(StatusMessage::KEY, $message);
    }
}
