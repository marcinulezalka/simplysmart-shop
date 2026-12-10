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

namespace Simplysmart\Shop\Returns;

use Simplysmart\Shop\Invoicing\InvoiceLines;
use Simplysmart\Shop\Models\Order;

/**
 * Kwoty zwrotu z cen, które klient zapłacił (pozycje faktury od brutto — Invoicing\InvoiceLines, z rozłożonym
 * rabatem): zwracane sztuki pozycji zamówienia zdejmuje się od końca jej pozycji faktury (sztuka z resztą groszy
 * pierwsza), pomijając sztuki zwrócone wcześniej; dostawa wraca, gdy zwrot domyka całe zamówienie. Wynik daje też
 * ilość i kwotę dla każdej pozycji faktury — do korekty częściowej.
 */
final class ReturnAmounts
{
    /**
     * @param array<int, int> $already id pozycji zamówienia → sztuki zwrócone wcześniej
     * @param array<int, int> $requested id pozycji zamówienia → sztuki w tym zwrocie
     * @return array{items: array<int, int>, lines: array<int, array{int, int}>, shipping: int, total: int}
     */
    public static function for(Order $order, array $already, array $requested): array
    {
        $rows = InvoiceLines::rows($order);
        $items = [];
        $lines = [];
        foreach ($requested as $orderItemId => $quantity) {
            $units = [];
            foreach ($rows as $index => $row) {
                if ($row['orderItemId'] === $orderItemId) {
                    $unit = intdiv($row['gross'], $row['quantity']);
                    for ($n = 0; $n < $row['quantity']; $n++) {
                        $units[] = [$index, $n === $row['quantity'] - 1 ? $row['gross'] - $unit * ($row['quantity'] - 1) : $unit];
                    }
                }
            }
            $taken = array_slice(array_reverse($units), $already[$orderItemId] ?? 0, $quantity);
            $items[$orderItemId] = array_sum(array_column($taken, 1));
            foreach ($taken as [$index, $gross]) {
                $lines[$index] = [($lines[$index][0] ?? 0) + 1, ($lines[$index][1] ?? 0) + $gross];
            }
        }
        $shipping = 0;
        $order->loadMissing('items');
        $whole = $order->items->every(static fn($item): bool => ($already[$item->id] ?? 0) + ($requested[$item->id] ?? 0) >= $item->quantity);
        if ($whole) {
            foreach ($rows as $index => $row) {
                if ($row['orderItemId'] === null) {
                    $lines[$index] = [1, $row['gross']];
                    $shipping = $row['gross'];
                }
            }
        }

        return ['items' => $items, 'lines' => $lines, 'shipping' => $shipping, 'total' => array_sum($items) + $shipping];
    }
}
