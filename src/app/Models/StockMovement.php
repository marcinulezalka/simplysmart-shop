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

use Illuminate\Database\Eloquent\Model;
use Simplysmart\Shop\Enums\StockMovementType;
use Simplysmart\Shop\Models\Relations\BelongsToVariant;
use Simplysmart\Shop\Models\Relations\BelongsToWarehouse;

/**
 * Ruch magazynowy (`shop_stock_movements`, tylko dopisywany): rodzaj (Enums\StockMovementType), zmiana ilości ze znakiem,
 * stan magazynu po ruchu, numer dokumentu (np. WZ, faktura dostawcy), notatka i klucz pary ruchów przesunięcia.
 * Kto zapisał ruch — w historii tabeli (aktor triggera).
 *
 * @property int $id
 * @property int $organization_id
 * @property int $warehouse_id
 * @property int $variant_id
 * @property StockMovementType $type
 * @property int $quantity
 * @property int $balance
 * @property string|null $reference
 * @property string|null $note
 * @property string|null $transfer_key
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property-read Warehouse|null $warehouse
 * @property-read Variant|null $variant
 */
final class StockMovement extends Model
{
    use BelongsToVariant;
    use BelongsToWarehouse;

    public const string TABLE = 'shop_stock_movements';

    public const string TYPE = 'type';

    public const string QUANTITY = 'quantity';

    public const string BALANCE = 'balance';

    public const string REFERENCE = 'reference';

    public const int REFERENCE_MAX_LENGTH = 64;

    public const string NOTE = 'note';

    public const int NOTE_MAX_LENGTH = 500;

    public const string TRANSFER_KEY = 'transfer_key';

    protected $table = self::TABLE;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'organization_id' => 'integer',
            Warehouse::FOREIGN_KEY => 'integer',
            Variant::FOREIGN_KEY => 'integer',
            self::TYPE => StockMovementType::class,
            self::QUANTITY => 'integer',
            self::BALANCE => 'integer',
            self::REFERENCE => 'string',
            self::NOTE => 'string',
            self::TRANSFER_KEY => 'string',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
