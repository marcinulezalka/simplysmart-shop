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

namespace Simplysmart\Shop\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\DataModel;
use Simplysmart\Polygon\Models\Invoice;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\Relations\BelongsToOrganization;
use Simplysmart\Shop\Enums\OrderStatus;
use Simplysmart\Shop\Enums\ShippingCarrier;
use Simplysmart\Shop\Orders\OrderAddress;

/**
 * Zamówienie (`shop_orders`): numer `RRRR/NNNNNN` kolejny w organizacji i roku, `status` (Enums\OrderStatus), `name` —
 * kupujący, kontakt (e-mail, telefon), konto klienta (gość — null), kwoty brutto w groszach (produkty, rabat, dostawa —
 * od etapu 8, razem), kod rabatowy jako tekst z chwili złożenia (kod może później zniknąć), darmowa dostawa z kodu,
 * adres dostawy i do faktury jako kopia (Orders\OrderAddress), uwagi, język witryny, czas złożenia, anulowania i opłacenia
 * oraz termin płatności (płatności — Models\Payment, etap 7), dostawa (metoda, przewoźnik, punkt odbioru, pobranie,
 * waga — etap 8; przesyłki — Models\Shipment) i faktura (prośba o fakturę, faktura polygonu, błąd, wysłanie klientowi —
 * etap 9).
 * Tworzy je tylko Orders\PlaceOrder.
 *
 * @property int $organization_id
 * @property int|null $shop_account_id
 * @property string $number
 * @property OrderStatus $status
 * @property string $email
 * @property string|null $phone
 * @property int $subtotal
 * @property int $discount_total
 * @property int $shipping_total
 * @property int $total
 * @property int|null $discount_code_id
 * @property string|null $discount_code
 * @property bool $free_shipping
 * @property array<string, string|null> $shipping_address
 * @property array<string, string|null> $billing_address
 * @property string|null $notes
 * @property string $locale
 * @property CarbonImmutable $placed_at
 * @property CarbonImmutable|null $cancelled_at
 * @property CarbonImmutable|null $paid_at
 * @property CarbonImmutable|null $payment_due_at
 * @property-read Collection<int, Payment> $payments
 * @property int|null $shipping_method_id
 * @property string|null $shipping_method_name
 * @property ShippingCarrier|null $shipping_carrier
 * @property string|null $shipping_point
 * @property bool $cash_on_delivery
 * @property int $cod_fee
 * @property int $weight
 * @property-read Collection<int, Shipment> $shipments
 * @property bool $invoice_requested
 * @property int|null $invoice_id
 * @property string|null $invoice_error
 * @property CarbonImmutable|null $invoice_notified_at
 * @property CarbonImmutable|null $correction_notified_at
 * @property-read Invoice|null $invoice
 * @property-read Collection<int, OrderReturn> $returns
 * @property-read Collection<int, OrderItem> $items
 * @property-read ShopAccount|null $account
 */
final class Order extends DataModel
{
    use BelongsToOrganization;

    public const string TABLE = 'shop_orders';

    public const string FOREIGN_KEY = 'order_id';

    public const string NUMBER = 'number';

    public const int NUMBER_MAX_LENGTH = 20;

    public const string EMAIL = 'email';

    public const string PHONE = 'phone';

    /** Wartość produktów brutto w groszach. */
    public const string SUBTOTAL = 'subtotal';

    public const string DISCOUNT_TOTAL = 'discount_total';

    public const string SHIPPING_TOTAL = 'shipping_total';

    /** Do zapłaty brutto w groszach: produkty − rabat + dostawa. */
    public const string TOTAL = 'total';

    /** Wpisany kod rabatowy (tekst z chwili złożenia). */
    public const string DISCOUNT_CODE = 'discount_code';

    public const string FREE_SHIPPING = 'free_shipping';

    public const string SHIPPING_ADDRESS = 'shipping_address';

    public const string BILLING_ADDRESS = 'billing_address';

    public const string NOTES = 'notes';

    public const int NOTES_MAX_LENGTH = 1000;

    public const string LOCALE = 'locale';

    public const string PLACED_AT = 'placed_at';

    public const string CANCELLED_AT = 'cancelled_at';

    /** Czas opłacenia (etap 7); null — nieopłacone. */
    public const string PAID_AT = 'paid_at';

    /** Termin płatności; po nim nieopłacone zamówienie jest anulowane. Null — bez płatności online. */
    public const string PAYMENT_DUE_AT = 'payment_due_at';

    /** Nazwa metody dostawy na witrynie z chwili złożenia (etap 8). */
    public const string SHIPPING_METHOD_NAME = 'shipping_method_name';

    public const string SHIPPING_CARRIER = 'shipping_carrier';

    /** Punkt odbioru (kod paczkomatu InPost). */
    public const string SHIPPING_POINT = 'shipping_point';

    /** Płatność przy odbiorze — bez płatności online i terminu płatności. */
    public const string CASH_ON_DELIVERY = 'cash_on_delivery';

    /** Dopłata za pobranie w groszach (część `shipping_total`). */
    public const string COD_FEE = 'cod_fee';

    /** Waga produktów w gramach (z wag wariantów). */
    public const string WEIGHT = 'weight';

    /** Klient prosi o fakturę (etap 9) — dane nabywcy z adresu do faktury. */
    public const string INVOICE_REQUESTED = 'invoice_requested';

    public const string INVOICE_ID = 'invoice_id';

    public const string INVOICE_ERROR = 'invoice_error';

    public const string INVOICE_NOTIFIED_AT = 'invoice_notified_at';

    public const string CORRECTION_NOTIFIED_AT = 'correction_notified_at';

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [ColumnNames::STATUS => 'placed', ColumnNames::IS_ACTIVE => true, self::DISCOUNT_TOTAL => 0, self::SHIPPING_TOTAL => 0, self::FREE_SHIPPING => false];

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, self::FOREIGN_KEY);
    }

    /**
     * @return BelongsTo<ShopAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(ShopAccount::class, ShopAccount::FOREIGN_KEY);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, self::FOREIGN_KEY);
    }

    /**
     * @return HasMany<Shipment, $this>
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, self::FOREIGN_KEY);
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, self::INVOICE_ID);
    }

    /**
     * @return HasMany<OrderReturn, $this>
     */
    public function returns(): HasMany
    {
        return $this->hasMany(OrderReturn::class, self::FOREIGN_KEY);
    }

    public function isPaid(): bool
    {
        return $this->paid_at !== null;
    }

    public function shippingAddress(): OrderAddress
    {
        return OrderAddress::fromArray($this->shipping_address);
    }

    public function billingAddress(): OrderAddress
    {
        return OrderAddress::fromArray($this->billing_address);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            Organization::FOREIGN_KEY => 'integer',
            ShopAccount::FOREIGN_KEY => 'integer',
            self::NUMBER => 'string',
            ColumnNames::STATUS => OrderStatus::class,
            self::EMAIL => 'string',
            self::PHONE => 'string',
            self::SUBTOTAL => 'integer',
            self::DISCOUNT_TOTAL => 'integer',
            self::SHIPPING_TOTAL => 'integer',
            self::TOTAL => 'integer',
            DiscountCode::FOREIGN_KEY => 'integer',
            self::DISCOUNT_CODE => 'string',
            self::FREE_SHIPPING => 'boolean',
            self::SHIPPING_ADDRESS => 'array',
            self::BILLING_ADDRESS => 'array',
            self::NOTES => 'string',
            self::LOCALE => 'string',
            self::PLACED_AT => 'immutable_datetime',
            self::CANCELLED_AT => 'immutable_datetime',
            self::PAID_AT => 'immutable_datetime',
            self::PAYMENT_DUE_AT => 'immutable_datetime',
            ShippingMethod::FOREIGN_KEY => 'integer',
            self::SHIPPING_METHOD_NAME => 'string',
            self::SHIPPING_CARRIER => ShippingCarrier::class,
            self::SHIPPING_POINT => 'string',
            self::CASH_ON_DELIVERY => 'boolean',
            self::COD_FEE => 'integer',
            self::WEIGHT => 'integer',
            self::INVOICE_REQUESTED => 'boolean',
            self::INVOICE_ID => 'integer',
            self::INVOICE_ERROR => 'string',
            self::INVOICE_NOTIFIED_AT => 'immutable_datetime',
            self::CORRECTION_NOTIFIED_AT => 'immutable_datetime',
        ];
    }
}
