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

namespace Simplysmart\Shop\Cart;

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Shop\Enums\ProductStatus;
use Simplysmart\Shop\Inventory\InsufficientStock;
use Simplysmart\Shop\Inventory\Reservations;
use Simplysmart\Shop\Models\Cart;
use Simplysmart\Shop\Models\CartItem;
use Simplysmart\Shop\Models\DiscountCode;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Models\Variant;

/**
 * Zmiany koszyka: każda ilość pozycji to rezerwacja stanu pod kluczem koszyka (Inventory\Reservations — od dodania,
 * odnawiana przy każdej zmianie i wizycie w koszyku), więc koszyk nie przyjmie więcej, niż jest dostępne (stan minus
 * cudze rezerwacje i bufor bezpieczeństwa). refresh() przed pokazaniem koszyka i złożeniem zamówienia odnawia
 * rezerwacje, zmniejsza ilości, których już nie ma, i usuwa pozycje, których nie można kupić.
 */
final readonly class ShoppingCart
{
    public function __construct(
        private Reservations $reservations,
        private ConnectionInterface $database,
    ) {}

    /**
     * Dokłada sztuki wariantu (razem nie więcej niż CartItem::MAX_QUANTITY).
     *
     * @throws InsufficientStock gdy dostępnych sztuk jest za mało
     */
    public function add(Cart $cart, Variant $variant, int $quantity): void
    {
        $item = $this->item($cart, $variant);
        $this->set($cart, $variant, min(CartItem::MAX_QUANTITY, ($item->quantity ?? 0) + max(1, $quantity)));
    }

    /**
     * Ustawia ilość wariantu; zero usuwa pozycję.
     *
     * @throws InsufficientStock gdy dostępnych sztuk jest za mało
     */
    public function set(Cart $cart, Variant $variant, int $quantity): void
    {
        $quantity = min(CartItem::MAX_QUANTITY, max(0, $quantity));
        if ($quantity === 0) {
            $this->remove($cart, $variant);

            return;
        }
        $this->database->transaction(function () use ($cart, $variant, $quantity): void {
            $this->reservations->reserve($variant, $quantity, $cart->holder());
            $item = $this->item($cart, $variant) ?? (new CartItem())->forceFill([Cart::FOREIGN_KEY => $cart->id, Variant::FOREIGN_KEY => $variant->id]);
            $item->forceFill([CartItem::QUANTITY => $quantity])->save();
            $cart->touch();
        });
    }

    public function remove(Cart $cart, Variant $variant): void
    {
        $this->database->transaction(function () use ($cart, $variant): void {
            $this->reservations->release($cart->holder(), $variant);
            $this->item($cart, $variant)?->delete();
            $cart->touch();
        });
    }

    public function applyCode(Cart $cart, ?DiscountCode $code): void
    {
        $cart->forceFill([DiscountCode::FOREIGN_KEY => $code?->id])->save();
    }

    /**
     * Odnawia rezerwacje pozycji; ilości, których już nie ma, zmniejsza do dostępnych, a pozycje niedostępne lub
     * wycofane z witryny usuwa.
     *
     * @return int liczba zmienionych pozycji
     */
    public function refresh(Cart $cart): int
    {
        $changed = 0;
        foreach ($this->items($cart) as $item) {
            $variant = $item->variant;
            if (! $variant instanceof Variant || ! self::purchasable($variant)) {
                if ($variant instanceof Variant) {
                    $this->reservations->release($cart->holder(), $variant);
                }
                $item->delete();
                $changed++;

                continue;
            }
            try {
                $this->reservations->reserve($variant, $item->quantity, $cart->holder());
            } catch (InsufficientStock $exception) {
                $this->set($cart, $variant, $exception->available);
                $changed++;
            }
        }
        if ($changed > 0) {
            $cart->touch();
        }

        return $changed;
    }

    /**
     * Zwalnia rezerwacje i usuwa koszyk (po złożeniu zamówienia).
     */
    public function clear(Cart $cart): void
    {
        $this->reservations->release($cart->holder());
        $cart->delete();
    }

    /**
     * Usuwa koszyki bez zmian dłużej niż $days dni (z rezerwacjami) i zwraca ich liczbę.
     */
    public function prune(int $days): int
    {
        $query = Cart::query();
        $query->where('updated_at', '<', CarbonImmutable::now()->subDays($days));
        $count = 0;
        foreach ($query->lazyById() as $cart) {
            $this->clear($cart);
            $count++;
        }

        return $count;
    }

    /**
     * Wariant widoczny na witrynie: włączony, a jego produkt opublikowany, włączony i nieusunięty.
     */
    public static function purchasable(Variant $variant): bool
    {
        $product = $variant->product;

        return $variant->is_active && ! $variant->trashed() && $product instanceof Product
            && $product->is_active && $product->status === ProductStatus::Published;
    }

    /**
     * Pozycje koszyka z wariantem (także usuniętym — refresh() go zwalnia) i jego produktem.
     *
     * @return Collection<int, CartItem>
     */
    public function items(Cart $cart): Collection
    {
        $query = CartItem::query();
        $query->where(Cart::FOREIGN_KEY, $cart->id)->orderBy(ColumnNames::ID);
        $items = $query->get();
        $variants = Variant::query();
        $variants->withoutGlobalScope(SoftDeletingScope::class);
        $variants->with('product');
        $variants->whereKey($items->pluck(Variant::FOREIGN_KEY)->all());
        $found = $variants->get()->keyBy(ColumnNames::ID);
        foreach ($items as $item) {
            $item->setRelation('variant', $found->get($item->variant_id));
        }

        return $items;
    }

    private function item(Cart $cart, Variant $variant): ?CartItem
    {
        $query = CartItem::query();
        $query->where(Cart::FOREIGN_KEY, $cart->id)->where(Variant::FOREIGN_KEY, $variant->id);

        return $query->first();
    }
}
