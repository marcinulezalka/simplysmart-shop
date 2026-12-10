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
    'description' => 'Order :number',
    'pay' => 'Pay :total',
    'due' => 'You can pay until :date — after that the order will be cancelled.',
    'failed' => 'We could not start the payment. Please try again in a moment.',
    'paid' => 'The order is paid.',
    'paid_badge' => 'paid',
    'status_paid' => 'Paid on :date.',
    'status_cancelled' => 'Order cancelled.',
    'status_pending' => 'We are waiting for the payment confirmation.',
];
