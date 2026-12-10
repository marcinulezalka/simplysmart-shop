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
use Illuminate\Validation\ValidationException;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Shop\Catalog\CatalogSettings;
use Simplysmart\Shop\Catalog\CategoryManagement;
use Simplysmart\Shop\Enums\ShopAdminPermission;
use Simplysmart\Shop\Http\Requests\Admin\CategoryRequest;
use Simplysmart\Shop\Models\Category;
use Simplysmart\Shop\Queries\CategoryTree;
use Simplysmart\Shop\Support\AdminContext;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sekcja „Kategorie” panelu (`catalog.view`): drzewo kategorii bieżącej organizacji z treścią w językach sklepu,
 * a z `catalog.manage` dodanie, zmiana w rozwijanym formularzu i usunięcie (Catalog\CategoryManagement).
 */
final readonly class CategoryController
{
    public const string INDEX = 'catalog.categories.index';

    public function __construct(
        private AdminContext $context,
        private CategoryTree $tree,
        private CategoryManagement $management,
        private CatalogSettings $settings,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function index(): View
    {
        return $this->views->make('shop::admin.catalog.categories', [
            'rows' => $this->tree->rows($this->context->organization()),
            'locales' => $this->settings->locales(),
            'canManage' => $this->context->can(ShopAdminPermission::CatalogManage),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = $this->management->create($this->context->organization(), $request->toCategoryData($this->parentId($request)));

        return $this->back(text('shop::admin.categories.created', ['name' => $category->name]));
    }

    public function update(CategoryRequest $request, string $category): RedirectResponse
    {
        $record = $this->find($category);
        $this->management->update($record, $request->toCategoryData($this->parentId($request)));

        return $this->back(text('shop::admin.categories.updated', ['name' => $record->name]));
    }

    public function destroy(string $category): RedirectResponse
    {
        $record = $this->find($category);
        $this->management->delete($record);

        return $this->back(text('shop::admin.categories.deleted', ['name' => $record->name]));
    }

    /**
     * @throws ValidationException gdy wskazanej kategorii nadrzędnej nie ma w organizacji
     */
    private function parentId(CategoryRequest $request): ?int
    {
        $token = $request->parentToken();

        if ($token === null) {
            return null;
        }

        $parent = $this->tree->find($this->context->organization(), $token)
            ?? throw ValidationException::withMessages([CategoryRequest::PARENT => text('shop::admin.categories.parent_missing')]);

        return $parent->id;
    }

    private function find(string $token): Category
    {
        return $this->tree->find($this->context->organization(), $token) ?? throw new NotFoundHttpException();
    }

    private function back(string $message): RedirectResponse
    {
        return $this->redirect->route($this->context->route(self::INDEX))->with(StatusMessage::KEY, $message);
    }
}
