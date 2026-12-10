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
    'order_placed' => [
        'subject' => 'Order :number',
        'greeting' => 'Hello :name,',
        'lead' => 'thank you for order :number. Here is its summary.',
        'subtotal' => 'Products',
        'discount' => 'Discount (:code)',
        'total' => 'Total',
        'shipping' => 'Shipping address',
        'billing' => 'Billing details',
        'payment_later' => 'We will contact you about payment and delivery.',
        'open' => 'View order',
        'pay' => 'Pay for the order',
        'pay_until' => 'The order awaits payment until :date — after that it will be cancelled.',
        'cash_on_delivery' => 'cash on delivery',
        'cod_info' => 'You will pay for the order on delivery.',
    ],
    'shipment_sent' => [
        'subject' => 'Order :number shipped',
        'greeting' => 'Hello :name,',
        'lead' => 'order :number is on its way (:method). Tracking number:',
        'track' => 'Track the parcel',
        'returns' => 'You can request a return until :date.',
        'return_link' => 'Request a return',
    ],
    'order_cancelled' => [
        'subject' => 'Order :number cancelled',
        'greeting' => 'Hello :name,',
        'lead' => 'we did not receive the payment for order :number in time, so it has been cancelled.',
        'again' => 'If you still want these products, please place the order again.',
    ],
    'order_invoice' => [
        'subject' => 'Invoice :number for order :order',
        'correction_subject' => 'Correction invoice :number for order :order',
        'greeting' => 'Hello :name,',
        'lead' => 'please find attached invoice :number for order :order.',
        'correction_lead' => 'please find attached correction invoice :number for the cancelled order :order.',
        'attachment' => 'You can also find the invoice in the order in your account.',
    ],
    'return_updated' => [
        'subject' => 'Return :number — :status',
        'greeting' => 'Hello :name,',
        'status' => 'return :number: :status.',
        'next' => [
            'requested' => 'We will check the request and write when we accept it.',
            'accepted' => 'Send the products to the shop address — we refund the money (:amount) when the parcel arrives.',
            'received' => 'The parcel arrived. We will refund :amount within a few days.',
            'refunded' => 'We refunded :amount.',
            'rejected' => 'We cannot accept this return.',
        ],
    ],
    'newsletter_confirm' => [
        'subject' => 'Confirm your newsletter subscription',
        'lead' => 'Click to confirm your newsletter subscription.',
        'action' => 'Confirm subscription',
        'ignore' => 'The link is valid for :days days. If this was not you, ignore this message — without confirmation we will send nothing more.',
    ],
];
