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
use Simplysmart\Shop\Enums\ShipmentStatus;
use Simplysmart\Shop\Enums\ShippingCarrier;

/**
 * Przesyłka zamówienia nadana u przewoźnika (`shop_shipments`): przewoźnik, identyfikator u przewoźnika, numer do
 * śledzenia i adres śledzenia, stan (Enums\ShipmentStatus), ścieżka etykiety PDF na dysku prywatnym, czas
 * powiadomienia klienta o numerze. `name` — numer zamówienia. Zapis tylko przez Shipping\Shipments.
 *
 * @property int $organization_id
 * @property int $order_id
 * @property ShippingCarrier $carrier
 * @property ShipmentStatus $status
 * @property string|null $external_id
 * @property string|null $tracking_number
 * @property string|null $tracking_url
 * @property string|null $label_path
 * @property CarbonImmutable|null $notified_at
 * @property-read Order|null $order
 */
final class Shipment extends DataModel
{
    use BelongsToOrganization;

    public const string TABLE = 'shop_shipments';

    public const string CARRIER = 'carrier';

    public const string EXTERNAL_ID = 'external_id';

    public const string TRACKING_NUMBER = 'tracking_number';

    public const string TRACKING_URL = 'tracking_url';

    public const int TEXT_MAX_LENGTH = 64;

    public const int URL_MAX_LENGTH = 500;

    public const string LABEL_PATH = 'label_path';

    /** Kiedy kupujący dostał e-mail z numerem przesyłki. */
    public const string NOTIFIED_AT = 'notified_at';

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [ColumnNames::STATUS => 'created', ColumnNames::IS_ACTIVE => true];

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
            self::CARRIER => ShippingCarrier::class,
            ColumnNames::STATUS => ShipmentStatus::class,
            self::EXTERNAL_ID => 'string',
            self::TRACKING_NUMBER => 'string',
            self::TRACKING_URL => 'string',
            self::LABEL_PATH => 'string',
            self::NOTIFIED_AT => 'immutable_datetime',
        ];
    }
}
