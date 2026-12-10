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

namespace Simplysmart\Shop\Http\Requests\Admin;

use Illuminate\Validation\Rule;
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Shop\Enums\StockMovementType;
use Simplysmart\Shop\Models\StockMovement;

/**
 * Ruch magazynowy z panelu: rodzaj ręczny (przyjęcie, wydanie, korekta), magazyn (token — rozwiązuje kontroler
 * w organizacji), ilość (przy korekcie — policzony stan, może być zero), numer dokumentu i notatka. Przesunięcie
 * (StockTransferRequest) podaje dwa magazyny.
 */
class StockMovementRequest extends AdminFormRequest
{
    public const string TYPE = 'type';

    public const string WAREHOUSE = 'warehouse';

    public const string QUANTITY = 'quantity';

    public const int QUANTITY_MAX = 1_000_000;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            self::TYPE => ['required', Rule::in(array_map(static fn(StockMovementType $type): string => $type->value, StockMovementType::manual()))],
            self::WAREHOUSE => ['required', 'string', 'max:64'],
            ...$this->commonRules($this->input(self::TYPE) === StockMovementType::Adjustment->value ? 0 : 1),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function commonRules(int $minimum): array
    {
        return [
            self::QUANTITY => ['required', 'integer', 'min:' . $minimum, 'max:' . self::QUANTITY_MAX],
            StockMovement::REFERENCE => ['nullable', 'string', 'max:' . StockMovement::REFERENCE_MAX_LENGTH],
            StockMovement::NOTE => ['nullable', 'string', 'max:' . StockMovement::NOTE_MAX_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            self::TYPE => text_data('shop::' . StockMovement::class, StockMovement::TYPE),
            self::WAREHOUSE => text('shop::admin.stock.warehouse'),
            self::QUANTITY => text('shop::admin.stock.quantity'),
            StockMovement::REFERENCE => text_data('shop::' . StockMovement::class, StockMovement::REFERENCE),
            StockMovement::NOTE => text_data('shop::' . StockMovement::class, StockMovement::NOTE),
        ];
    }

    public function type(): StockMovementType
    {
        return StockMovementType::from(RequestInput::required($this, self::TYPE));
    }

    public function quantity(): int
    {
        return $this->integer(self::QUANTITY);
    }

    public function reference(): ?string
    {
        return RequestInput::text($this, StockMovement::REFERENCE);
    }

    public function note(): ?string
    {
        return RequestInput::text($this, StockMovement::NOTE);
    }
}
