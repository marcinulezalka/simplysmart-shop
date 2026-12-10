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
use Illuminate\Validation\ValidationException;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Shop\Catalog\ProductImages;
use Simplysmart\Shop\Http\Requests\Admin\ProductImageRequest;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Queries\ProductList;
use Simplysmart\Shop\Support\AdminContext;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Galeria w kartotece produktu (`catalog.manage`): dodanie zdjęcia z pliku (Catalog\ProductImages — walidacja przed
 * dekodowaniem, WebP bez EXIF) z opcjonalnym wariantem i tekstem alternatywnym oraz usunięcie zdjęcia z plikami.
 */
final readonly class ProductImageController
{
    public function __construct(
        private AdminContext $context,
        private ProductList $products,
        private ProductImages $images,
        private Redirector $redirect,
    ) {}

    /**
     * @throws ValidationException gdy wskazanego wariantu nie ma w produkcie
     */
    public function store(ProductImageRequest $request, string $product): RedirectResponse
    {
        $record = $this->products->find($this->context->organization(), $product) ?? throw new NotFoundHttpException();
        $token = $request->variantToken();
        $variant = $token === null ? null : ($record->variants->firstWhere(ColumnNames::TOKEN, $token)
            ?? throw ValidationException::withMessages([ProductImageRequest::VARIANT => text('shop::admin.images.variant_missing')]));
        $this->images->store($record, $request->upload(), $variant, $request->alt());

        return $this->back($record, text('shop::admin.images.created'));
    }

    public function destroy(string $image): RedirectResponse
    {
        $record = $this->products->findImage($this->context->organization(), $image) ?? throw new NotFoundHttpException();
        $this->images->delete($record);

        return $this->back($record->product ?? throw new NotFoundHttpException(), text('shop::admin.images.deleted'));
    }

    private function back(Product $product, string $message): RedirectResponse
    {
        return $this->redirect->route($this->context->route(ProductController::EDIT), ['product' => $product->token])->with(StatusMessage::KEY, $message);
    }
}
