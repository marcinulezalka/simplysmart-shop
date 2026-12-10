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

return [
    'product_status' => [
        'draft' => 'Szkic',
        'published' => 'Opublikowany',
        'archived' => 'Wycofany',
    ],
    'stock_movement_type' => [
        'receipt' => 'Przyjęcie',
        'issue' => 'Wydanie',
        'adjustment' => 'Korekta (inwentaryzacja)',
        'transfer_out' => 'Przesunięcie — wydanie',
        'transfer_in' => 'Przesunięcie — przyjęcie',
        'sale' => 'Sprzedaż',
    ],
];
