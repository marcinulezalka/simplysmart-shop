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
use Simplysmart\Shop\Catalog\CatalogSettings;
use Simplysmart\Shop\Catalog\FeatureManagement;
use Simplysmart\Shop\Enums\ShopAdminPermission;
use Simplysmart\Shop\Http\Requests\Admin\FeatureRequest;
use Simplysmart\Shop\Http\Requests\Admin\FeatureValueRequest;
use Simplysmart\Shop\Models\Feature;
use Simplysmart\Shop\Models\FeatureValue;
use Simplysmart\Shop\Queries\FeatureList;
use Simplysmart\Shop\Support\AdminContext;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sekcja „Cechy” panelu (`catalog.view`): cechy bieżącej organizacji z wartościami, a z `catalog.manage` dodanie,
 * zmiana i usunięcie cech i wartości (Catalog\FeatureManagement; wartości w użyciu nie da się usunąć).
 */
final readonly class FeatureController
{
    public const string INDEX = 'catalog.features.index';

    public function __construct(
        private AdminContext $context,
        private FeatureList $features,
        private FeatureManagement $management,
        private CatalogSettings $settings,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function index(): View
    {
        return $this->views->make('shop::admin.catalog.features', [
            'features' => $this->features->all($this->context->organization()),
            'locales' => $this->settings->locales(),
            'canManage' => $this->context->can(ShopAdminPermission::CatalogManage),
        ]);
    }

    public function store(FeatureRequest $request): RedirectResponse
    {
        $feature = $this->management->create($this->context->organization(), $request->toFeatureData());

        return $this->back(text('shop::admin.features.created', ['name' => $feature->name]));
    }

    public function update(FeatureRequest $request, string $feature): RedirectResponse
    {
        $record = $this->find($feature);
        $this->management->update($record, $request->toFeatureData());

        return $this->back(text('shop::admin.features.updated', ['name' => $record->name]));
    }

    public function destroy(string $feature): RedirectResponse
    {
        $record = $this->find($feature);
        $this->management->delete($record);

        return $this->back(text('shop::admin.features.deleted', ['name' => $record->name]));
    }

    public function storeValue(FeatureValueRequest $request, string $feature): RedirectResponse
    {
        $value = $this->management->createValue($this->find($feature), $request->toValueData());

        return $this->back(text('shop::admin.features.value_created', ['name' => $value->name]));
    }

    public function updateValue(FeatureValueRequest $request, string $value): RedirectResponse
    {
        $record = $this->findValue($value);
        $this->management->updateValue($record, $request->toValueData());

        return $this->back(text('shop::admin.features.value_updated', ['name' => $record->name]));
    }

    public function destroyValue(string $value): RedirectResponse
    {
        $record = $this->findValue($value);
        $this->management->deleteValue($record);

        return $this->back(text('shop::admin.features.value_deleted', ['name' => $record->name]));
    }

    private function find(string $token): Feature
    {
        return $this->features->find($this->context->organization(), $token) ?? throw new NotFoundHttpException();
    }

    private function findValue(string $token): FeatureValue
    {
        return $this->features->findValue($this->context->organization(), $token) ?? throw new NotFoundHttpException();
    }

    private function back(string $message): RedirectResponse
    {
        return $this->redirect->route($this->context->route(self::INDEX))->with(StatusMessage::KEY, $message);
    }
}
