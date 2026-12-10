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
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\DataModel;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Models\Relations\BelongsToOrganization;
use Simplysmart\Shop\Enums\PaymentStatus;

/**
 * Płatność zamówienia u operatora (`shop_payments`) — jedna na każdą próbę zapłaty: `token` idzie do operatora jako
 * nasz identyfikator (Tpay: `hiddenDescription`, w powiadomieniu `tr_crc`), `status` (Enums\PaymentStatus), operator,
 * identyfikator transakcji i tytuł u operatora, kwota brutto w groszach, adres płatności, czas opłacenia i zwrotu.
 * `name` — numer zamówienia. Zapis tylko przez Payments\*.
 *
 * @property int $organization_id
 * @property int $order_id
 * @property PaymentStatus $status
 * @property string $provider
 * @property string|null $external_id
 * @property string|null $title
 * @property int $amount
 * @property int $refunded_amount
 * @property string|null $payment_url
 * @property CarbonImmutable|null $paid_at
 * @property CarbonImmutable|null $refunded_at
 * @property-read Order|null $order
 */
final class Payment extends DataModel
{
    use BelongsToOrganization;

    public const string TABLE = 'shop_payments';

    public const string PROVIDER = 'provider';

    public const string EXTERNAL_ID = 'external_id';

    public const string TITLE = 'title';

    public const int EXTERNAL_MAX_LENGTH = 64;

    public const string AMOUNT = 'amount';

    /** Kwota już zwrócona w groszach (zwroty częściowe, etap 10a). */
    public const string REFUNDED_AMOUNT = 'refunded_amount';

    public const string PAYMENT_URL = 'payment_url';

    public const int PAYMENT_URL_MAX_LENGTH = 1000;

    public const string PAID_AT = 'paid_at';

    public const string REFUNDED_AT = 'refunded_at';

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [ColumnNames::STATUS => 'pending', ColumnNames::IS_ACTIVE => true];

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, Order::FOREIGN_KEY);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            Organization::FOREIGN_KEY => 'integer',
            Order::FOREIGN_KEY => 'integer',
            ColumnNames::STATUS => PaymentStatus::class,
            self::PROVIDER => 'string',
            self::EXTERNAL_ID => 'string',
            self::TITLE => 'string',
            self::AMOUNT => 'integer',
            self::REFUNDED_AMOUNT => 'integer',
            self::PAYMENT_URL => 'string',
            self::PAID_AT => 'immutable_datetime',
            self::REFUNDED_AT => 'immutable_datetime',
        ];
    }
}
