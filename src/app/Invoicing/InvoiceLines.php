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

namespace Simplysmart\Shop\Invoicing;

use Simplysmart\Polygon\Enums\InvoiceTax;
use Simplysmart\Polygon\Invoicing\InvoiceItemData;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\OrderItem;
use Simplysmart\Shop\Support\Money;

/**
 * Pozycje faktury zamówienia od cen brutto (InvoiceItemData::gross() polygonu), tak żeby suma brutto faktury była równa
 * zapłaconej kwocie: rabat zamówienia rozkłada się na pozycje proporcjonalnie do ich wartości (reszta groszy na
 * największe), pozycja, której wartość po rabacie nie dzieli się na ilość, rozpada się na dwie (n−1 sztuk i jedna
 * z resztą), a dostawa (z dopłatą za pobranie) jest osobną pozycją ze stawką pozycji o największej wartości. Stawka
 * pozycji z kopii zamówienia; bez stawki — zwolniona.
 */
final class InvoiceLines
{
    /**
     * @return list<InvoiceItemData>
     */
    public static function for(Order $order): array
    {
        return array_map(
            static fn(array $row): InvoiceItemData => self::line($row['name'], $row['quantity'], $row['gross'], $row['rate']),
            self::rows($order),
        );
    }

    /**
     * Pozycje faktury z pozycją zamówienia, z której pochodzą (dostawa — null), w kolejności faktury.
     *
     * @return list<array{name: string, quantity: int, gross: int, rate: string|null, orderItemId: int|null}>
     */
    public static function rows(Order $order): array
    {
        $items = array_values($order->items->sortBy('id')->all());
        $totals = array_map(static fn(OrderItem $item): int => $item->total, $items);
        $discounts = self::allocate($order->discount_total, $totals);
        $rows = [];
        foreach ($items as $index => $item) {
            $name = $item->variant_name === null ? $item->product_name : $item->product_name . ' (' . $item->variant_name . ')';
            foreach (self::split($item->quantity, $item->total - $discounts[$index]) as [$quantity, $gross]) {
                $rows[] = ['name' => $name, 'quantity' => $quantity, 'gross' => $gross, 'rate' => $item->tax_rate, 'orderItemId' => $item->id];
            }
        }
        if ($order->shipping_total > 0) {
            $main = null;
            foreach ($items as $item) {
                $main = $main === null || $item->total > $main->total ? $item : $main;
            }
            $rows[] = ['name' => text('shop::invoices.shipping', ['method' => $order->shipping_method_name ?? '']), 'quantity' => 1, 'gross' => $order->shipping_total, 'rate' => $main?->tax_rate, 'orderItemId' => null];
        }

        return $rows;
    }

    /**
     * Rozdział kwoty na części proporcjonalne do wag (metoda największych reszt).
     *
     * @param list<int> $weights
     * @return list<int>
     */
    public static function allocate(int $amount, array $weights): array
    {
        $total = array_sum($weights);
        if ($amount <= 0 || $total <= 0) {
            return array_fill(0, count($weights), 0);
        }
        $shares = [];
        $remainders = [];
        foreach ($weights as $index => $weight) {
            $exact = $amount * $weight;
            $shares[$index] = intdiv($exact, $total);
            $remainders[$index] = $exact % $total;
        }
        arsort($remainders);
        $left = $amount - array_sum($shares);
        foreach (array_keys($remainders) as $index) {
            if ($left <= 0) {
                break;
            }
            $shares[$index]++;
            $left--;
        }

        return array_values($shares);
    }

    /**
     * Ilość i wartość pozycji; wartość niepodzielna na ilość — dwie części (n−1 sztuk i jedna z resztą).
     *
     * @return list<array{int, int}>
     */
    private static function split(int $quantity, int $gross): array
    {
        $unit = intdiv($gross, max(1, $quantity));
        $rest = $gross - $unit * $quantity;
        if ($rest === 0 || $quantity === 1) {
            return [[$quantity, $gross]];
        }

        return [[$quantity - 1, $unit * ($quantity - 1)], [1, $unit + $rest]];
    }

    private static function line(string $name, int $quantity, int $gross, ?string $rate): InvoiceItemData
    {
        $unit = number_format(intdiv($gross, max(1, $quantity)) / Money::CENTS, 2, '.', '');

        return InvoiceItemData::gross($name, (string) $quantity, $unit, $rate === null ? InvoiceTax::Exempt : InvoiceTax::Rate, $rate, text('shop::invoices.unit'));
    }
}
