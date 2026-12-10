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
        'draft' => 'Draft',
        'published' => 'Published',
        'archived' => 'Withdrawn',
    ],
    'stock_movement_type' => [
        'receipt' => 'Receipt',
        'issue' => 'Issue',
        'adjustment' => 'Adjustment (stocktake)',
        'transfer_out' => 'Transfer — out',
        'transfer_in' => 'Transfer — in',
        'sale' => 'Sale',
    ],
];
