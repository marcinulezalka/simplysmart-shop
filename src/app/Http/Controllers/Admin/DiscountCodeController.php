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
use Simplysmart\Shop\Discounts\DiscountCodeManagement;
use Simplysmart\Shop\Discounts\DiscountCodes;
use Simplysmart\Shop\Enums\DiscountType;
use Simplysmart\Shop\Http\Requests\Admin\DiscountCodeRequest;
use Simplysmart\Shop\Models\DiscountCode;
use Simplysmart\Shop\Support\AdminContext;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sekcja „Kody rabatowe” panelu (`promotions.manage`): kody bieżącej organizacji z rodzajem, wartością, progiem
 * i okresem ważności; dodanie, zmiana i usunięcie (Discounts\DiscountCodeManagement).
 */
final readonly class DiscountCodeController
{
    public const string INDEX = 'promotions.codes.index';

    public function __construct(
        private AdminContext $context,
        private DiscountCodes $codes,
        private DiscountCodeManagement $management,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function index(): View
    {
        return $this->views->make('shop::admin.promotions.codes', [
            'codes' => $this->codes->all($this->context->organization()),
            'types' => DiscountType::cases(),
        ]);
    }

    public function store(DiscountCodeRequest $request): RedirectResponse
    {
        $code = (new DiscountCode())->forceFill([Organization::FOREIGN_KEY => $this->context->organization()->id]);
        $this->management->save($code, $request->toDiscountCodeData());

        return $this->back(text('shop::admin.discounts.created', ['code' => $code->code]));
    }

    public function update(DiscountCodeRequest $request, string $code): RedirectResponse
    {
        $record = $this->find($code);
        $this->management->save($record, $request->toDiscountCodeData());

        return $this->back(text('shop::admin.discounts.updated', ['code' => $record->code]));
    }

    public function destroy(string $code): RedirectResponse
    {
        $record = $this->find($code);
        $this->management->delete($record);

        return $this->back(text('shop::admin.discounts.deleted', ['code' => $record->code]));
    }

    private function find(string $token): DiscountCode
    {
        return $this->codes->find($this->context->organization(), $token) ?? throw new NotFoundHttpException();
    }

    private function back(string $message): RedirectResponse
    {
        return $this->redirect->route($this->context->route(self::INDEX))->with(StatusMessage::KEY, $message);
    }
}
