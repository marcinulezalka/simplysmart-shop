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
use Simplysmart\Shop\Catalog\CatalogSettings;
use Simplysmart\Shop\Catalog\ProductData;
use Simplysmart\Shop\Catalog\ProductImages;
use Simplysmart\Shop\Catalog\ProductManagement;
use Simplysmart\Shop\Catalog\TaxRateOptions;
use Simplysmart\Shop\Enums\ProductStatus;
use Simplysmart\Shop\Enums\ShopAdminPermission;
use Simplysmart\Shop\Http\Requests\Admin\ProductRequest;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Queries\CategoryTree;
use Simplysmart\Shop\Queries\FeatureList;
use Simplysmart\Shop\Queries\LowestRecentPrice;
use Simplysmart\Shop\Queries\ProductList;
use Simplysmart\Shop\Support\AdminContext;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sekcja „Produkty” panelu (`catalog.view`): lista produktów bieżącej organizacji z wyszukiwaniem i kartoteka
 * produktu z wariantami, cenami (z najniższą ceną z 30 dni — Omnibus) i galerią; z `catalog.manage` dodanie
 * produktu z pierwszym wariantem, zmiana kartoteki i usunięcie (Catalog\ProductManagement). Warianty i zdjęcia
 * zapisują VariantController i ProductImageController.
 */
final readonly class ProductController
{
    public const string INDEX = 'catalog.products.index';

    public const string EDIT = 'catalog.products.edit';

    public const string SEARCH = 'q';

    /** Szerokość miniatury zdjęcia w kartotece (najmniejszy plik nie węższy). */
    public const int THUMBNAIL_WIDTH = 400;

    public function __construct(
        private AdminContext $context,
        private ProductList $products,
        private ProductManagement $management,
        private CategoryTree $tree,
        private FeatureList $features,
        private TaxRateOptions $taxRates,
        private CatalogSettings $settings,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function index(Request $request): View
    {
        $organization = $this->context->organization();
        $search = RequestInput::text($request, self::SEARCH);

        return $this->views->make('shop::admin.catalog.products', [
            'products' => $this->products->page($organization, $search),
            'search' => $search,
            'rows' => $this->tree->rows($organization),
            'taxRates' => $this->taxRates->options(),
            'standardTaxRate' => $this->taxRates->standardId(),
            'locales' => $this->settings->locales(),
            'canManage' => $this->context->can(ShopAdminPermission::CatalogManage),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = $this->management->create($this->context->organization(), $this->productData($request), $request->toVariantData());

        return $this->toEdit($product, text('shop::admin.products.created', ['name' => $product->name]));
    }

    public function edit(string $product, LowestRecentPrice $lowest, ProductImages $images): View
    {
        $record = $this->find($product);
        $organization = $this->context->organization();

        return $this->views->make('shop::admin.catalog.product', [
            'product' => $record,
            'features' => $this->features->all($organization),
            'rows' => $this->tree->rows($organization),
            'taxRates' => $this->taxRates->options($record->tax_rate_id),
            'statuses' => ProductStatus::cases(),
            'lowestPrices' => $record->variants->mapWithKeys(static fn($variant): array => [$variant->id => $variant->compare_at_price === null ? null : $lowest->for($variant)])->all(),
            'imageUrls' => $record->images->mapWithKeys(static fn($image): array => [$image->id => $images->url($image, self::THUMBNAIL_WIDTH)])->all(),
            'settings' => $this->settings,
            'locales' => $this->settings->locales(),
            'canManage' => $this->context->can(ShopAdminPermission::CatalogManage),
        ]);
    }

    public function update(ProductRequest $request, string $product): RedirectResponse
    {
        $record = $this->find($product);
        $this->management->update($record, $this->productData($request));

        return $this->toEdit($record, text('shop::admin.products.updated', ['name' => $record->name]));
    }

    public function destroy(string $product): RedirectResponse
    {
        $record = $this->find($product);
        $this->management->delete($record);

        return $this->redirect->route($this->context->route(self::INDEX))->with(StatusMessage::KEY, text('shop::admin.products.deleted', ['name' => $record->name]));
    }

    /**
     * @throws ValidationException gdy kategorii głównej nie ma w organizacji
     */
    private function productData(ProductRequest $request): ProductData
    {
        $organization = $this->context->organization();
        $categoryId = null;
        $token = $request->categoryToken();

        if ($token !== null) {
            $category = $this->tree->find($organization, $token)
                ?? throw ValidationException::withMessages([ProductRequest::CATEGORY => text('shop::admin.categories.parent_missing')]);
            $categoryId = $category->id;
        }

        return $request->toProductData(
            $categoryId,
            $this->tree->ids($organization, $request->tokens(ProductRequest::CATEGORIES)),
            $this->features->valueIds($organization, $request->tokens(ProductRequest::FEATURES), axis: false),
        );
    }

    private function find(string $token): Product
    {
        return $this->products->find($this->context->organization(), $token) ?? throw new NotFoundHttpException();
    }

    private function toEdit(Product $product, string $message): RedirectResponse
    {
        return $this->redirect->route($this->context->route(self::EDIT), ['product' => $product->token])->with(StatusMessage::KEY, $message);
    }
}
