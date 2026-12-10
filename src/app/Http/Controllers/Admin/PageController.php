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
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Shop\Catalog\CatalogSettings;
use Simplysmart\Shop\Enums\Icon;
use Simplysmart\Shop\Enums\SectionStyle;
use Simplysmart\Shop\Enums\SectionType;
use Simplysmart\Shop\Http\Requests\Admin\PageRequest;
use Simplysmart\Shop\Models\Page;
use Simplysmart\Shop\Queries\CategoryTree;
use Simplysmart\Shop\Storefront\ProductSort;
use Simplysmart\Shop\Support\AdminContext;
use Simplysmart\Shop\Website\PageManagement;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sekcja „Strony” panelu (`website.manage`): strony witryny bieżącej organizacji (strona główna pierwsza) z dodaniem,
 * a na ekranie strony — jej ustawienia i treść w językach oraz sekcje (Http\Controllers\Admin\PageSectionController)
 * w kolejności wyświetlania. Logika: Website\PageManagement.
 */
final readonly class PageController
{
    public const string INDEX = 'website.pages.index';

    public const string EDIT = 'website.pages.edit';

    public function __construct(
        private AdminContext $context,
        private PageManagement $pages,
        private CatalogSettings $settings,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function index(): View
    {
        return $this->views->make('shop::admin.website.pages', [
            'pages' => $this->pages->all($this->context->organization()),
            'locales' => $this->settings->locales(),
        ]);
    }

    public function edit(string $page, CategoryTree $tree): View
    {
        $record = $this->find($page);
        $sections = $record->sections();
        $sections->with('category');
        $sections->orderBy(ColumnNames::SORT_ORDER)->orderBy(ColumnNames::ID);
        $record->setRelation('sections', $sections->get());
        $record->load('translations');

        return $this->views->make('shop::admin.website.page', [
            'page' => $record,
            'locales' => $this->settings->locales(),
            'rows' => $tree->rows($this->context->organization()),
            'types' => SectionType::cases(),
            'styles' => SectionStyle::cases(),
            'sorts' => ProductSort::cases(),
            'icons' => Icon::sectionItems(),
        ]);
    }

    public function store(PageRequest $request): RedirectResponse
    {
        $page = $this->pages->create($this->context->organization(), $request->toPageData());

        return $this->redirect->route($this->context->route(self::EDIT), ['page' => $page->token])
            ->with(StatusMessage::KEY, text('shop::admin.pages.created', ['name' => $page->name]));
    }

    public function update(PageRequest $request, string $page): RedirectResponse
    {
        $record = $this->find($page);
        $this->pages->update($record, $request->toPageData());

        return $this->redirect->route($this->context->route(self::EDIT), ['page' => $record->token])
            ->with(StatusMessage::KEY, text('shop::admin.pages.updated', ['name' => $record->name]));
    }

    public function destroy(string $page): RedirectResponse
    {
        $record = $this->find($page);
        $this->pages->delete($record);

        return $this->redirect->route($this->context->route(self::INDEX))
            ->with(StatusMessage::KEY, text('shop::admin.pages.deleted', ['name' => $record->name]));
    }

    private function find(string $token): Page
    {
        return $this->pages->find($this->context->organization(), $token) ?? throw new NotFoundHttpException();
    }
}
