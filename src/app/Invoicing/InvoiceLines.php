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
        $items = array_values($order->items->all());
        $totals = array_map(static fn(OrderItem $item): int => $item->total, $items);
        $discounts = self::allocate($order->discount_total, $totals);
        $lines = [];
        foreach ($items as $index => $item) {
            $name = $item->variant_name === null ? $item->product_name : $item->product_name . ' (' . $item->variant_name . ')';
            array_push($lines, ...self::split($name, $item->quantity, $item->total - $discounts[$index], $item->tax_rate));
        }
        if ($order->shipping_total > 0) {
            $main = null;
            foreach ($items as $item) {
                $main = $main === null || $item->total > $main->total ? $item : $main;
            }
            $lines[] = self::line(text('shop::invoices.shipping', ['method' => $order->shipping_method_name ?? '']), 1, $order->shipping_total, $main?->tax_rate);
        }

        return $lines;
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
     * @return list<InvoiceItemData>
     */
    private static function split(string $name, int $quantity, int $gross, ?string $rate): array
    {
        $unit = intdiv($gross, max(1, $quantity));
        $rest = $gross - $unit * $quantity;
        if ($rest === 0 || $quantity === 1) {
            return [self::line($name, $quantity, $gross, $rate)];
        }

        return [self::line($name, $quantity - 1, $unit * ($quantity - 1), $rate), self::line($name, 1, $unit + $rest, $rate)];
    }

    private static function line(string $name, int $quantity, int $gross, ?string $rate): InvoiceItemData
    {
        $unit = number_format(intdiv($gross, max(1, $quantity)) / Money::CENTS, 2, '.', '');

        return InvoiceItemData::gross($name, (string) $quantity, $unit, $rate === null ? InvoiceTax::Exempt : InvoiceTax::Rate, $rate, text('shop::invoices.unit'));
    }
}
