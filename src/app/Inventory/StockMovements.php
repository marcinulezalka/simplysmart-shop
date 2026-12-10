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

namespace Simplysmart\Shop\Inventory;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Enums\StockMovementType;
use Simplysmart\Shop\Models\StockLevel;
use Simplysmart\Shop\Models\StockMovement;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Models\Warehouse;

/**
 * Jedyny zapis stanu magazynu: każda zmiana to ruch (Models\StockMovement) z tą samą różnicą i stanem po ruchu,
 * w transakcji z blokadą wiersza stanu (równoległe ruchy tego wariantu w tym magazynie czekają na siebie). Przyjęcie
 * dodaje, wydanie odejmuje, korekta ustawia policzony stan, przesunięcie to para ruchów ze wspólnym kluczem. Stan
 * nie spada poniżej zera — poza sprzedażą wariantu sprzedawanego bez stanu (towar na zamówienie).
 */
final readonly class StockMovements
{
    public function __construct(private ConnectionInterface $database) {}

    /**
     * Ruch ręczny lub sprzedaż: $quantity to liczba sztuk (dodatnia), a przy korekcie — policzony stan.
     *
     * @throws InsufficientStock gdy wydanie lub sprzedaż przekracza stan magazynu
     */
    public function record(Warehouse $warehouse, Variant $variant, StockMovementType $type, int $quantity, ?string $reference = null, ?string $note = null): StockMovement
    {
        if ($quantity < 0 || ($quantity === 0 && $type !== StockMovementType::Adjustment)) {
            throw new \InvalidArgumentException('Ilość ruchu musi być dodatnia (korekta — nieujemna).');
        }

        return $this->database->transaction(fn(): StockMovement => $this->apply($warehouse, $variant, $type, $quantity, $reference, $note, null));
    }

    /**
     * Przesunięcie $quantity sztuk między magazynami tej samej organizacji.
     *
     * @return array{StockMovement, StockMovement} ruch wydania i przyjęcia
     *
     * @throws InsufficientStock gdy magazyn źródłowy ma za mało towaru
     */
    public function transfer(Warehouse $from, Warehouse $to, Variant $variant, int $quantity, ?string $reference = null, ?string $note = null): array
    {
        if ($quantity <= 0 || $from->id === $to->id || $from->organization_id !== $to->organization_id) {
            throw new \InvalidArgumentException('Przesunięcie wymaga dodatniej ilości i dwóch magazynów jednej organizacji.');
        }

        $key = Str::lower(Str::random(32));

        return $this->database->transaction(fn(): array => [
            $this->apply($from, $variant, StockMovementType::TransferOut, $quantity, $reference, $note, $key),
            $this->apply($to, $variant, StockMovementType::TransferIn, $quantity, $reference, $note, $key),
        ]);
    }

    private function apply(Warehouse $warehouse, Variant $variant, StockMovementType $type, int $quantity, ?string $reference, ?string $note, ?string $transferKey): StockMovement
    {
        $level = $this->lockedLevel($warehouse, $variant);
        $change = match ($type) {
            StockMovementType::Receipt, StockMovementType::TransferIn, StockMovementType::Cancellation, StockMovementType::CustomerReturn => $quantity,
            StockMovementType::Issue, StockMovementType::TransferOut, StockMovementType::Sale => -$quantity,
            StockMovementType::Adjustment => $quantity - $level->quantity,
        };
        $balance = $level->quantity + $change;

        if ($balance < 0 && ! ($type === StockMovementType::Sale && $variant->allow_backorder)) {
            throw new InsufficientStock($quantity, max(0, $level->quantity));
        }

        $level->forceFill([StockLevel::QUANTITY => $balance])->save();
        $movement = (new StockMovement())->forceFill([
            Organization::FOREIGN_KEY => $warehouse->organization_id,
            Warehouse::FOREIGN_KEY => $warehouse->id,
            Variant::FOREIGN_KEY => $variant->id,
            StockMovement::TYPE => $type,
            StockMovement::QUANTITY => $change,
            StockMovement::BALANCE => $balance,
            StockMovement::REFERENCE => $reference,
            StockMovement::NOTE => $note,
            StockMovement::TRANSFER_KEY => $transferKey,
        ]);
        $movement->save();

        return $movement;
    }

    private function lockedLevel(Warehouse $warehouse, Variant $variant): StockLevel
    {
        $query = StockLevel::query();
        $query->where(Warehouse::FOREIGN_KEY, $warehouse->id)->where(Variant::FOREIGN_KEY, $variant->id)->lockForUpdate();
        $level = $query->first();

        if ($level instanceof StockLevel) {
            return $level;
        }

        $level = (new StockLevel())->forceFill([Warehouse::FOREIGN_KEY => $warehouse->id, Variant::FOREIGN_KEY => $variant->id, StockLevel::QUANTITY => 0]);
        $level->save();

        return $level;
    }
}
