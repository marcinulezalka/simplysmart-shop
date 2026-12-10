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
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Shop\Http\Requests\Admin\SectionRequest;
use Simplysmart\Shop\Models\Page;
use Simplysmart\Shop\Models\PageSection;
use Simplysmart\Shop\Queries\CategoryTree;
use Simplysmart\Shop\Support\AdminContext;
use Simplysmart\Shop\Website\PageManagement;
use Simplysmart\Shop\Website\SectionManagement;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sekcje strony witryny w panelu (`website.manage`): dodanie na koniec strony, zapis, przesunięcie w górę albo w dół
 * (`direction`: `up` / `down`) i usunięcie (Website\SectionManagement). Po każdej zmianie wraca na ekran strony.
 */
final readonly class PageSectionController
{
    public const string DIRECTION = 'direction';

    public function __construct(
        private AdminContext $context,
        private PageManagement $pages,
        private SectionManagement $sections,
        private CategoryTree $tree,
        private Redirector $redirect,
    ) {}

    public function store(SectionRequest $request, string $page): RedirectResponse
    {
        $record = $this->pages->find($this->context->organization(), $page) ?? throw new NotFoundHttpException();
        $section = $this->sections->create($record, $request->toSectionData($this->categoryId($request)));

        return $this->back($record, text('shop::admin.blocks.created', ['name' => $section->type->label()]));
    }

    public function update(SectionRequest $request, string $section): RedirectResponse
    {
        $record = $this->find($section);
        $this->sections->update($record, $request->toSectionData($this->categoryId($request)));

        return $this->back($record->page, text('shop::admin.blocks.updated', ['name' => $record->type->label()]));
    }

    public function move(Request $request, string $section): RedirectResponse
    {
        $record = $this->find($section);
        $this->sections->move($record, $request->input(self::DIRECTION) === 'up' ? SectionManagement::UP : SectionManagement::DOWN);

        return $this->back($record->page, text('shop::admin.blocks.moved', ['name' => $record->type->label()]));
    }

    public function destroy(string $section): RedirectResponse
    {
        $record = $this->find($section);
        $this->sections->delete($record);

        return $this->back($record->page, text('shop::admin.blocks.deleted', ['name' => $record->type->label()]));
    }

    /**
     * @throws ValidationException gdy wskazanej kategorii nie ma w organizacji
     */
    private function categoryId(SectionRequest $request): ?int
    {
        $token = $request->categoryToken();

        if ($token === null) {
            return null;
        }

        $category = $this->tree->find($this->context->organization(), $token)
            ?? throw ValidationException::withMessages([SectionRequest::CATEGORY => text('shop::admin.blocks.category_missing')]);

        return $category->id;
    }

    private function find(string $token): PageSection
    {
        return $this->sections->find($this->context->organization(), $token) ?? throw new NotFoundHttpException();
    }

    private function back(?Page $page, string $message): RedirectResponse
    {
        return $page === null
            ? $this->redirect->route($this->context->route(PageController::INDEX))->with(StatusMessage::KEY, $message)
            : $this->redirect->route($this->context->route(PageController::EDIT), ['page' => $page->token])->with(StatusMessage::KEY, $message);
    }
}
