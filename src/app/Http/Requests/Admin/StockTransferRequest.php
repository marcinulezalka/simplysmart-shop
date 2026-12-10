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

/**
 * Przesunięcie towaru między dwoma różnymi magazynami organizacji (tokeny — rozwiązuje kontroler): ilość dodatnia,
 * numer dokumentu (MM) i notatka.
 */
final class StockTransferRequest extends StockMovementRequest
{
    public const string FROM = 'from';

    public const string TO = 'to';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            self::FROM => ['required', 'string', 'max:64'],
            self::TO => ['required', 'string', 'max:64', 'different:' . self::FROM],
            ...$this->commonRules(1),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            self::FROM => text('shop::admin.stock.from'),
            self::TO => text('shop::admin.stock.to'),
        ];
    }
}
