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

namespace Simplysmart\Shop\Orders;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Database\ConnectionInterface;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Dictionaries\TaxRate;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Cart\CartLine;
use Simplysmart\Shop\Cart\CartSummaries;
use Simplysmart\Shop\Cart\CartSummary;
use Simplysmart\Shop\Cart\ShoppingCart;
use Simplysmart\Shop\Inventory\InsufficientStock;
use Simplysmart\Shop\Mail\OrderPlacedMail;
use Simplysmart\Shop\Models\Cart;
use Simplysmart\Shop\Models\DiscountCode;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\OrderItem;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Models\ShippingMethod;
use Simplysmart\Shop\Models\ShopAccount;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Payments\PaymentSettings;
use Simplysmart\Shop\Providers\ShopServiceProvider;
use Simplysmart\Shop\Shipping\ShippingQuote;
use Simplysmart\Shop\Shipping\ShippingQuotes;

/**
 * Złożenie zamówienia z koszyka: najpierw odnowienie rezerwacji poza transakcją (poprawione ilości zostają w koszyku,
 * a klient wraca do niego — Orders\CartChanged), potem w jednej transakcji blokada koszyka (podwójne kliknięcie nie
 * złoży dwóch zamówień), ponowne odnowienie, numer (Orders\OrderNumbers),
 * zamówienie z kopią pozycji (nazwy, SKU, cena, stawka VAT) i kwotami z Cart\CartSummaries, ruchy sprzedaży
 * (Orders\OrderStock — stan schodzi przy złożeniu), zwolnienie rezerwacji i usunięcie koszyka. Kod rabatowy, który
 * w chwili złożenia nie działa, nie trafia do zamówienia. Przy włączonych płatnościach zamówienie dostaje termin
 * płatności (`shop.payments.cancel_after_hours`) — chyba że klient płaci przy odbiorze. Dostawa (etap 8): cena wybranej
 * metody dla kraju, wagi i wartości produktów (Shipping\ShippingQuotes) z dopłatą za pobranie; organizacja bez metod
 * dostawy przyjmuje zamówienie bez dostawy. Po zatwierdzeniu idzie potwierdzenie na e-mail zamówienia.
 */
final readonly class PlaceOrder
{
    public function __construct(
        private ConnectionInterface $database,
        private ShoppingCart $carts,
        private CartSummaries $summaries,
        private OrderNumbers $numbers,
        private OrderStock $stock,
        private Mailer $mailer,
        private PaymentSettings $payments,
        private ShippingQuotes $shipping,
    ) {}

    /**
     * @throws CartChanged gdy koszyk jest pusty albo zmienił się przy odnowieniu rezerwacji
     * @throws ShippingUnavailable gdy metoda dostawy nie obsługuje zamówienia
     */
    public function handle(Cart $cart, CheckoutData $data, ?ShopAccount $customer): Order
    {
        if ($this->carts->refresh($cart) > 0) {
            throw new CartChanged();
        }
        try {
            $order = $this->database->transaction(fn(): Order => $this->place($cart, $data, $customer));
        } catch (InsufficientStock) {
            throw new CartChanged();
        }
        $this->mailer->to($order->email)->queue((new OrderPlacedMail(ShopServiceProvider::ZONE, $order))->forOrganization($order->organization_id));

        return $order;
    }

    private function place(Cart $cart, CheckoutData $data, ?ShopAccount $customer): Order
    {
        $lock = Cart::query();
        $lock->whereKey($cart->id)->lockForUpdate();
        $locked = $lock->first();
        if (! $locked instanceof Cart || $this->carts->refresh($locked) > 0) {
            throw new CartChanged();
        }
        $summary = $this->summaries->for($locked);
        if ($summary->isEmpty()) {
            throw new CartChanged();
        }
        $organization = Organization::query()->findOrFail($locked->organization_id);
        $now = CarbonImmutable::now();
        $discount = $summary->discount !== null && $summary->discount->works() ? $summary->discount : null;
        $quote = $this->shippingQuote($organization, $summary, $data);
        $shippingTotal = $quote?->total() ?? 0;
        $cashOnDelivery = $quote !== null && $quote->cashOnDelivery;

        $order = (new Order())->forceFill([
            Organization::FOREIGN_KEY => $organization->id,
            ShopAccount::FOREIGN_KEY => $customer?->id,
            Order::NUMBER => $this->numbers->next($organization, $now->year),
            ColumnNames::NAME => $data->name,
            Order::EMAIL => $data->email,
            Order::PHONE => $data->phone,
            Order::SUBTOTAL => $summary->subtotal(),
            Order::DISCOUNT_TOTAL => $summary->discountTotal(),
            Order::SHIPPING_TOTAL => $shippingTotal,
            Order::TOTAL => max(0, $summary->subtotal() - $summary->discountTotal()) + $shippingTotal,
            DiscountCode::FOREIGN_KEY => $discount?->code->id,
            Order::DISCOUNT_CODE => $discount?->code->code,
            Order::FREE_SHIPPING => $summary->freeShipping(),
            Order::SHIPPING_ADDRESS => $data->shipping->toArray(),
            Order::BILLING_ADDRESS => $data->billing->toArray(),
            Order::NOTES => $data->notes,
            Order::LOCALE => $data->locale,
            Order::PLACED_AT => $now,
            Order::PAYMENT_DUE_AT => $this->payments->enabled() && ! $cashOnDelivery ? $now->addHours($this->payments->cancelAfterHours()) : null,
            ShippingMethod::FOREIGN_KEY => $quote?->method->id,
            Order::SHIPPING_METHOD_NAME => $quote?->method->translatedName($data->locale),
            Order::SHIPPING_CARRIER => $quote?->method->carrier,
            Order::SHIPPING_POINT => $quote !== null && $quote->method->requires_point ? $data->shippingPoint : null,
            Order::CASH_ON_DELIVERY => $cashOnDelivery,
            Order::COD_FEE => $quote->codFee ?? 0,
            Order::WEIGHT => $summary->weight(),
            Order::INVOICE_REQUESTED => $data->invoiceRequested,
        ]);
        $order->save();

        foreach ($summary->lines as $line) {
            $this->item($order, $line);
            $this->stock->sell($organization, $line->variant, $line->quantity, $order->number);
        }
        $this->carts->clear($locked);

        return $order;
    }

    /**
     * Cena wybranej metody; null — organizacja nie ma metod dostawy (dostawa uzgadniana poza sklepem).
     *
     * @throws ShippingUnavailable
     */
    private function shippingQuote(Organization $organization, CartSummary $summary, CheckoutData $data): ?ShippingQuote
    {
        if (! $this->shipping->hasMethods($organization)) {
            return null;
        }
        $quote = $data->shippingMethod === null ? null : $this->shipping->quote($organization, $data->shippingMethod, $data->shippingCountryId, $summary->weight(), $summary->subtotal(), $summary->freeShipping(), $data->cashOnDelivery);
        if ($quote === null || ($quote->method->requires_point && $data->shippingPoint === null)) {
            throw new ShippingUnavailable();
        }

        return $quote;
    }

    private function item(Order $order, CartLine $line): void
    {
        $product = $line->variant->product;
        $rate = $product instanceof Product ? $product->taxRate : null;
        (new OrderItem())->forceFill([
            Order::FOREIGN_KEY => $order->id,
            Variant::FOREIGN_KEY => $line->variant->id,
            OrderItem::PRODUCT_NAME => $line->productName,
            OrderItem::VARIANT_NAME => $line->variantName,
            OrderItem::SKU => $line->variant->sku,
            OrderItem::UNIT_PRICE => $line->unitPrice,
            OrderItem::TAX_RATE => $rate instanceof TaxRate ? $rate->rate : null,
            OrderItem::QUANTITY => $line->quantity,
            OrderItem::TOTAL => $line->total(),
        ])->save();
    }
}
