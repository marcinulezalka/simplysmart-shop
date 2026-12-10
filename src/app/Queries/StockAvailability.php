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

namespace Simplysmart\Shop\Queries;

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Shop\Models\StockLevel;
use Simplysmart\Shop\Models\StockReservation;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Models\Warehouse;

/**
 * Dostępność wariantów: stan magazynów sprzedażowych (włączonych, nieusuniętych) minus rezerwacje, które jeszcze nie
 * wygasły (bez rezerwacji posiadacza $exceptHolder — jego własna nie blokuje mu zmiany ilości). Wariant sprzedawany
 * bez stanu można kupić zawsze. Wersja zbiorcza dla list witryny i panelu — dwa zapytania na całą listę.
 */
final readonly class StockAvailability
{
    public function __construct(private ConnectionInterface $database) {}

    public function available(Variant $variant, ?string $exceptHolder = null): int
    {
        return $this->forVariants([$variant->id], $exceptHolder)[$variant->id] ?? 0;
    }

    public function canBuy(Variant $variant, int $quantity = 1): bool
    {
        return $variant->allow_backorder || $this->available($variant) >= $quantity;
    }

    /**
     * Stan magazynów sprzedażowych bez rezerwacji.
     *
     * @param list<int> $variantIds
     * @return array<int, int> id wariantu → sztuki (warianty bez stanu — 0)
     */
    public function onHand(array $variantIds): array
    {
        $totals = array_fill_keys($variantIds, 0);

        if ($variantIds === []) {
            return $totals;
        }

        $rows = $this->database->table(StockLevel::TABLE)
            ->join(Warehouse::TABLE, Warehouse::TABLE . '.' . ColumnNames::ID, '=', StockLevel::TABLE . '.' . Warehouse::FOREIGN_KEY)
            ->whereIn(StockLevel::TABLE . '.' . Variant::FOREIGN_KEY, $variantIds)
            ->where(Warehouse::TABLE . '.' . Warehouse::IS_SELLABLE, true)
            ->where(Warehouse::TABLE . '.' . ColumnNames::IS_ACTIVE, true)
            ->whereNull(Warehouse::TABLE . '.' . ColumnNames::DELETED_AT)
            ->groupBy(StockLevel::TABLE . '.' . Variant::FOREIGN_KEY)
            ->selectRaw(StockLevel::TABLE . '.' . Variant::FOREIGN_KEY . ' as variant, sum(' . StockLevel::TABLE . '.' . StockLevel::QUANTITY . ') as total')
            ->get();

        foreach ($rows as $row) {
            $totals[self::integer($row->variant ?? null)] = self::integer($row->total ?? null);
        }

        return $totals;
    }

    /**
     * Sztuki w rezerwacjach, które nie wygasły.
     *
     * @param list<int> $variantIds
     * @return array<int, int>
     */
    public function reserved(array $variantIds, ?string $exceptHolder = null): array
    {
        $totals = array_fill_keys($variantIds, 0);

        if ($variantIds === []) {
            return $totals;
        }

        $query = $this->database->table(StockReservation::TABLE)
            ->whereIn(Variant::FOREIGN_KEY, $variantIds)
            ->where(StockReservation::EXPIRES_AT, '>', CarbonImmutable::now());

        if ($exceptHolder !== null) {
            $query->where(StockReservation::HOLDER, '!=', $exceptHolder);
        }

        foreach ($query->groupBy(Variant::FOREIGN_KEY)->selectRaw(Variant::FOREIGN_KEY . ' as variant, sum(' . StockReservation::QUANTITY . ') as total')->get() as $row) {
            $totals[self::integer($row->variant ?? null)] = self::integer($row->total ?? null);
        }

        return $totals;
    }

    /**
     * Dostępne sztuki (stan minus rezerwacje, nie mniej niż zero).
     *
     * @param list<int> $variantIds
     * @return array<int, int>
     */
    public function forVariants(array $variantIds, ?string $exceptHolder = null): array
    {
        $onHand = $this->onHand($variantIds);
        $reserved = $this->reserved($variantIds, $exceptHolder);

        return array_map(static fn(int $id): int => max(0, $onHand[$id] - $reserved[$id]), array_combine($variantIds, $variantIds));
    }

    private static function integer(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }
}
