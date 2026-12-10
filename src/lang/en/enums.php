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
        'cancellation' => 'Return from a cancelled order',
        'customer_return' => 'Customer return',
    ],
    'section_type' => [
        'hero' => 'Main banner',
        'category-tiles' => 'Category tiles',
        'product-grid' => 'Products',
        'promo' => 'Promotion',
        'trust-bar' => 'Highlights',
        'rich-text' => 'Text',
    ],
    'section_type_hint' => [
        'hero' => 'Uses: heading, text, button (label and address) and style.',
        'category-tiles' => 'Uses: category (its subcategories; empty — top categories), item count, heading and link.',
        'product-grid' => 'Uses: category (with subcategories; empty — whole catalog), item count, sorting, heading and link.',
        'promo' => 'Uses: heading, text, button (label and address) and style.',
        'trust-bar' => 'Uses: highlights (icon, title, caption) and an optional heading.',
        'rich-text' => 'Uses: heading and Markdown text.',
    ],
    'section_style' => [
        'brand' => 'Green background',
        'dark' => 'Dark background',
        'light' => 'Light background',
    ],
    'icon' => [
        'truck-delivery' => 'Delivery',
        'arrow-back-up' => 'Returns',
        'shield-check' => 'Security',
        'headset' => 'Support',
        'credit-card' => 'Payments',
        'gift' => 'Gift',
        'discount' => 'Discount',
        'star' => 'Star',
        'leaf' => 'Eco',
    ],
    'order_status' => [
        'placed' => 'Placed',
        'processing' => 'Processing',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ],
    'discount_type' => [
        'percent' => 'Percentage',
        'amount' => 'Amount',
        'free_shipping' => 'Free shipping',
    ],
    'payment_status' => [
        'pending' => 'Started',
        'paid' => 'Paid',
        'failed' => 'Failed',
        'refunded' => 'Refunded',
        'refund_failed' => 'Refund failed — refund manually in the Tpay panel',
    ],
    'shipping_carrier' => [
        'manual' => 'No integration',
        'inpost_locker' => 'InPost Parcel Locker',
        'inpost_courier' => 'InPost Courier',
        'polkurier' => 'Polkurier',
        'apaczka' => 'Apaczka',
    ],
    'shipment_status' => [
        'created' => 'Created',
        'confirmed' => 'Confirmed',
        'cancelled' => 'Cancelled',
    ],
    'return_status' => [
        'requested' => 'Requested',
        'accepted' => 'Accepted — awaiting the parcel',
        'received' => 'Goods received',
        'refunded' => 'Refunded',
        'rejected' => 'Rejected',
    ],
    'return_reason' => [
        'withdrawal' => 'Withdrawal from the contract',
        'damaged' => 'Damaged product',
        'wrong_item' => 'Wrong product',
        'other' => 'Other reason',
    ],
    'subscriber_status' => [
        'pending' => 'Awaiting confirmation',
        'confirmed' => 'Confirmed',
        'unsubscribed' => 'Unsubscribed',
    ],
    'campaign_status' => [
        'draft' => 'Draft',
        'sending' => 'Sending',
        'sent' => 'Sent',
    ],
];
