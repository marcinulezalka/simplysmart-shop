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
    'title' => 'Return from order :number',
    'lead' => 'Choose the products and the number of items to return. Once we accept the return, send the parcel back — we refund the money when it arrives.',
    'deadline' => 'You can request a return until :date.',
    'items' => 'Products',
    'ordered' => 'ordered: :ordered, returnable: :left',
    'reason' => 'Reason',
    'note' => 'Notes',
    'bank_account' => 'Bank account number for the refund',
    'how' => 'We refund to the card or account you paid with (cash on delivery — to the account you give). Delivery is refunded when you return the whole order.',
    'submit' => 'Request a return',
    'start' => 'Return products',
    'list' => 'Returns',
    'created' => 'Return :number requested. We sent the confirmation by e-mail.',
    'not_returnable' => 'This order can no longer be returned.',
    'nothing' => 'Choose at least one item to return.',
    'too_many' => 'You chose more items than can be returned.',
    'bank_account_required' => 'Enter a bank account number — the order was paid on delivery.',
    'wrong_status' => 'This return cannot move to this step now.',
    'refund_failed' => 'Tpay rejected the refund — try again or refund manually in the Tpay panel.',
    'correction_reason' => 'Return :number',
];
