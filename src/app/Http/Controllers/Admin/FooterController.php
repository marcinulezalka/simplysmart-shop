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
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Catalog\CatalogSettings;
use Simplysmart\Shop\Http\Requests\Admin\FooterColumnRequest;
use Simplysmart\Shop\Http\Requests\Admin\FooterLinkRequest;
use Simplysmart\Shop\Models\FooterColumn;
use Simplysmart\Shop\Models\FooterLink;
use Simplysmart\Shop\Models\Page;
use Simplysmart\Shop\Support\AdminContext;
use Simplysmart\Shop\Website\FooterManagement;
use Simplysmart\Shop\Website\PageManagement;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sekcja „Stopka” panelu (`website.manage`): kolumny stopki witryny bieżącej organizacji z odnośnikami do stron
 * witryny albo adresów — dodanie, zmiana i usunięcie kolumn i odnośników (Website\FooterManagement).
 */
final readonly class FooterController
{
    public const string INDEX = 'website.footer.index';

    public function __construct(
        private AdminContext $context,
        private FooterManagement $footer,
        private PageManagement $pages,
        private CatalogSettings $settings,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function index(): View
    {
        $organization = $this->context->organization();

        return $this->views->make('shop::admin.website.footer', [
            'columns' => $this->footer->columns($organization),
            'pages' => $this->pages->all($organization),
            'locales' => $this->settings->locales(),
        ]);
    }

    public function storeColumn(FooterColumnRequest $request): RedirectResponse
    {
        $column = (new FooterColumn())->forceFill([Organization::FOREIGN_KEY => $this->context->organization()->id]);
        $this->footer->saveColumn($column, $request->names(), $request->boolean(ColumnNames::IS_ACTIVE), $request->integer(ColumnNames::SORT_ORDER));

        return $this->back(text('shop::admin.footer.column_created', ['name' => $column->name]));
    }

    public function updateColumn(FooterColumnRequest $request, string $column): RedirectResponse
    {
        $record = $this->findColumn($column);
        $this->footer->saveColumn($record, $request->names(), $request->boolean(ColumnNames::IS_ACTIVE), $request->integer(ColumnNames::SORT_ORDER));

        return $this->back(text('shop::admin.footer.column_updated', ['name' => $record->name]));
    }

    public function destroyColumn(string $column): RedirectResponse
    {
        $record = $this->findColumn($column);
        $this->footer->deleteColumn($record);

        return $this->back(text('shop::admin.footer.column_deleted', ['name' => $record->name]));
    }

    public function storeLink(FooterLinkRequest $request, string $column): RedirectResponse
    {
        $link = new FooterLink();
        $this->footer->saveLink($link, $this->findColumn($column), $request->toFooterLinkData($this->pageId($request)));

        return $this->back(text('shop::admin.footer.link_created', ['name' => $link->name]));
    }

    public function updateLink(FooterLinkRequest $request, string $link): RedirectResponse
    {
        $record = $this->findLink($link);
        $column = $record->column ?? throw new NotFoundHttpException();
        $this->footer->saveLink($record, $column, $request->toFooterLinkData($this->pageId($request)));

        return $this->back(text('shop::admin.footer.link_updated', ['name' => $record->name]));
    }

    public function destroyLink(string $link): RedirectResponse
    {
        $record = $this->findLink($link);
        $this->footer->deleteLink($record);

        return $this->back(text('shop::admin.footer.link_deleted', ['name' => $record->name]));
    }

    /**
     * @throws ValidationException gdy wskazanej strony nie ma w organizacji
     */
    private function pageId(FooterLinkRequest $request): ?int
    {
        $token = $request->pageToken();

        if ($token === null) {
            return null;
        }

        $page = $this->pages->find($this->context->organization(), $token);

        return $page instanceof Page ? $page->id : throw ValidationException::withMessages([FooterLinkRequest::PAGE => text('shop::admin.footer.page_missing')]);
    }

    private function findColumn(string $token): FooterColumn
    {
        return $this->footer->findColumn($this->context->organization(), $token) ?? throw new NotFoundHttpException();
    }

    private function findLink(string $token): FooterLink
    {
        return $this->footer->findLink($this->context->organization(), $token) ?? throw new NotFoundHttpException();
    }

    private function back(string $message): RedirectResponse
    {
        return $this->redirect->route($this->context->route(self::INDEX))->with(StatusMessage::KEY, $message);
    }
}
