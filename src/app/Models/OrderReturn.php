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
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\Relations\BelongsToOrganization;
use Simplysmart\Shop\Enums\ReturnReason;
use Simplysmart\Shop\Enums\ReturnStatus;

/**
 * Zwrot zamówienia (`shop_returns`): `name` — numer zwrotu (`<numer zamówienia>/Z<n>`), stan (Enums\ReturnStatus),
 * powód i uwagi klienta, konto do zwrotu (zamówienie za pobraniem), kwota zwrotu brutto w groszach (pozycje i — gdy
 * wraca całe zamówienie — dostawa), notatka panelu, czasy zgłoszenia, przyjęcia towaru i zwrotu pieniędzy oraz
 * faktura korygująca polygonu. Pozycje: `shop_return_items`. Zapis tylko przez Returns\OrderReturns.
 *
 * @property int $organization_id
 * @property int $order_id
 * @property ReturnStatus $status
 * @property ReturnReason $reason
 * @property string|null $customer_note
 * @property string|null $bank_account
 * @property int $refund_amount
 * @property int $shipping_refund
 * @property string|null $decision_note
 * @property CarbonImmutable $requested_at
 * @property CarbonImmutable|null $received_at
 * @property CarbonImmutable|null $refunded_at
 * @property int|null $correction_invoice_id
 * @property-read Order|null $order
 * @property-read Collection<int, OrderReturnItem> $items
 */
final class OrderReturn extends DataModel
{
    use BelongsToOrganization;

    public const string TABLE = 'shop_returns';

    public const string FOREIGN_KEY = 'return_id';

    public const string REASON = 'reason';

    public const string CUSTOMER_NOTE = 'customer_note';

    public const int NOTE_MAX_LENGTH = 1000;

    /** Konto do zwrotu pieniędzy za zamówienie za pobraniem. */
    public const string BANK_ACCOUNT = 'bank_account';

    public const int BANK_ACCOUNT_MAX_LENGTH = 34;

    /** Kwota zwrotu brutto w groszach (razem z dostawą). */
    public const string REFUND_AMOUNT = 'refund_amount';

    /** Część kwoty zwrotu za dostawę (gdy wraca całe zamówienie). */
    public const string SHIPPING_REFUND = 'shipping_refund';

    public const string DECISION_NOTE = 'decision_note';

    public const string REQUESTED_AT = 'requested_at';

    public const string RECEIVED_AT = 'received_at';

    public const string REFUNDED_AT = 'refunded_at';

    public const string CORRECTION_INVOICE_ID = 'correction_invoice_id';

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [ColumnNames::STATUS => 'requested', ColumnNames::IS_ACTIVE => true, self::SHIPPING_REFUND => 0];

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, Order::FOREIGN_KEY);
    }

    /**
     * @return HasMany<OrderReturnItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderReturnItem::class, self::FOREIGN_KEY);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            Organization::FOREIGN_KEY => 'integer',
            Order::FOREIGN_KEY => 'integer',
            ColumnNames::STATUS => ReturnStatus::class,
            self::REASON => ReturnReason::class,
            self::CUSTOMER_NOTE => 'string',
            self::BANK_ACCOUNT => 'string',
            self::REFUND_AMOUNT => 'integer',
            self::SHIPPING_REFUND => 'integer',
            self::DECISION_NOTE => 'string',
            self::REQUESTED_AT => 'immutable_datetime',
            self::RECEIVED_AT => 'immutable_datetime',
            self::REFUNDED_AT => 'immutable_datetime',
            self::CORRECTION_INVOICE_ID => 'integer',
        ];
    }
}
