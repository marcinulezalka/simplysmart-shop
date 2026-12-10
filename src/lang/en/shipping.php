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
    'no_point' => 'The order has no pickup point (parcel locker).',
    'label_not_ready' => 'The label is not ready yet — the carrier is confirming the shipment. Refresh in a moment.',
    'not_configured' => 'The :carrier keys are missing from the keys file (.env.payments).',
    'no_connection' => 'No connection to :carrier. Please try again.',
    'no_sender' => 'Complete the sender details (SHOP_SENDER_* in .env).',
    'no_service' => 'The shipping method has no carrier service (Polkurier carrier code or Apaczka service number).',
    'no_cod_account' => 'No account for cash-on-delivery returns (COD_BANK_ACCOUNT in the keys file).',
    'cannot_ship' => 'This order cannot be shipped: it must be paid or cash on delivery, not cancelled, with a carrier method.',
    'already_shipped' => 'The order already has a shipment. To send another parcel, tick “Another parcel”.',
];
