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

namespace Simplysmart\Shop\Enums;

/**
 * Rodzaj ruchu magazynowego (`shop_stock_movements.type`): przyjęcie (dostawa, zwrot), wydanie (poza sprzedażą —
 * strata, próbka), korekta po inwentaryzacji (ustawia stan, ruch to różnica), przesunięcie między magazynami (para
 * ruchów ze wspólnym `transfer_key`), sprzedaż (złożone zamówienie, numer w `reference`) i zwrot z anulowanego
 * zamówienia (oddaje sprzedane sztuki do tych samych magazynów) oraz zwrot od klienta (towar odesłany w zwrocie, do magazynu
 * domyślnego). Etykiety: `shop::enums.stock_movement_type.*`.
 */
enum StockMovementType: string
{
    case Receipt = 'receipt';
    case Issue = 'issue';
    case Adjustment = 'adjustment';
    case TransferOut = 'transfer_out';
    case TransferIn = 'transfer_in';
    case Sale = 'sale';
    case Cancellation = 'cancellation';
    case CustomerReturn = 'customer_return';

    public function label(): string
    {
        return text('shop::enums.stock_movement_type.' . $this->value);
    }

    /**
     * Rodzaje, które osoba w panelu zapisuje formularzem ruchu (przesunięcie ma osobny formularz, sprzedaż i zwrot
     * z anulowania — zamówienie).
     *
     * @return list<self>
     */
    public static function manual(): array
    {
        return [self::Receipt, self::Issue, self::Adjustment];
    }
}
