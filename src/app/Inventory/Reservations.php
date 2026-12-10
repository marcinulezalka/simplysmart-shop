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

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\StockReservation;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Queries\StockAvailability;

/**
 * Rezerwacje dostępnego stanu dla posiadacza (np. koszyka z etapu 6 — magazyn zna tylko jego klucz): rezerwacja
 * ustawia ilość posiadacza dla wariantu (zero ją zwalnia) i odnawia termin (`shop.inventory.reservation_minutes`,
 * domyślnie 30 minut); sprawdza dostępność bez własnej rezerwacji posiadacza, chyba że wariant sprzedaje się bez stanu.
 * Rezerwacje tego samego wariantu są szeregowane blokadą wiersza wariantu, więc dwa koszyki nie zarezerwują jednej
 * ostatniej sztuki. Po terminie rezerwacja nie blokuje stanu; usuwa ją prune() (`shop:reservations:prune`).
 */
final readonly class Reservations
{
    public function __construct(
        private ConnectionInterface $database,
        private StockAvailability $availability,
        private InventorySettings $settings,
    ) {}

    /**
     * @throws InsufficientStock gdy dostępny stan (bez rezerwacji posiadacza) jest mniejszy niż $quantity
     */
    public function reserve(Variant $variant, int $quantity, string $holder): ?StockReservation
    {
        if ($quantity < 0 || $holder === '' || mb_strlen($holder) > StockReservation::HOLDER_MAX_LENGTH) {
            throw new \InvalidArgumentException('Rezerwacja wymaga nieujemnej ilości i klucza posiadacza.');
        }

        return $this->database->transaction(function () use ($variant, $quantity, $holder): ?StockReservation {
            $lock = Variant::query();
            $lock->whereKey($variant->id)->lockForUpdate();
            $locked = $lock->first() ?? throw new \LogicException('Wariant zniknął.');
            $query = StockReservation::query();
            $query->where(Variant::FOREIGN_KEY, $variant->id)->where(StockReservation::HOLDER, $holder);
            $reservation = $query->first();

            if ($quantity === 0) {
                $reservation?->delete();

                return null;
            }

            $available = $this->availability->available($locked, $holder);

            if (! $locked->allow_backorder && $available < $quantity) {
                throw new InsufficientStock($quantity, $available);
            }

            $reservation ??= new StockReservation();
            $reservation->forceFill([
                Organization::FOREIGN_KEY => $locked->organization_id,
                Variant::FOREIGN_KEY => $locked->id,
                StockReservation::QUANTITY => $quantity,
                StockReservation::HOLDER => $holder,
                StockReservation::EXPIRES_AT => $this->expiresAt(),
            ])->save();

            return $reservation;
        });
    }

    /**
     * Odnawia termin wszystkich rezerwacji posiadacza (np. przy każdej wizycie w koszyku).
     */
    public function extend(string $holder): int
    {
        return StockReservation::query()->where(StockReservation::HOLDER, $holder)->update([StockReservation::EXPIRES_AT => $this->expiresAt()]);
    }

    /**
     * Zwalnia rezerwacje posiadacza (wszystkie albo jednego wariantu).
     */
    public function release(string $holder, ?Variant $variant = null): int
    {
        $query = StockReservation::query();
        $query->where(StockReservation::HOLDER, $holder);

        if ($variant !== null) {
            $query->where(Variant::FOREIGN_KEY, $variant->id);
        }

        return $query->toBase()->delete();
    }

    /**
     * Usuwa wygasłe rezerwacje i zwraca ich liczbę.
     */
    public function prune(): int
    {
        $query = StockReservation::query();
        $query->where(StockReservation::EXPIRES_AT, '<=', CarbonImmutable::now());

        return $query->toBase()->delete();
    }

    private function expiresAt(): CarbonImmutable
    {
        return CarbonImmutable::now()->addMinutes($this->settings->reservationMinutes());
    }
}
