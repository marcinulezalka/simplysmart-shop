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
    'category' => [
        'name' => 'Working name',
        'parent_id' => 'Parent category',
        'organization_id' => 'Organization',
    ],
    'category_translation' => [
        'name' => 'Name',
        'category_id' => 'Category',
        'organization_id' => 'Organization',
        'locale' => 'Language',
        'slug' => 'Address (slug)',
        'description' => 'Description',
        'seo_title' => 'SEO title',
        'seo_description' => 'SEO description',
    ],
    'feature' => [
        'name' => 'Working name',
        'organization_id' => 'Organization',
        'code' => 'Code',
        'is_filterable' => 'Storefront filter',
        'is_variant_axis' => 'Distinguishes variants',
    ],
    'feature_value' => [
        'name' => 'Working name',
        'feature_id' => 'Feature',
        'code' => 'Code',
        'color' => 'Colour',
    ],
    'product' => [
        'name' => 'Working name',
        'organization_id' => 'Organization',
        'tax_rate_id' => 'VAT rate',
        'category_id' => 'Main category',
        'status' => 'Status',
    ],
    'product_translation' => [
        'name' => 'Name',
        'product_id' => 'Product',
        'organization_id' => 'Organization',
        'locale' => 'Language',
        'slug' => 'Address (slug)',
        'short_description' => 'Short description',
        'description' => 'Description',
        'seo_title' => 'SEO title',
        'seo_description' => 'SEO description',
    ],
    'variant' => [
        'name' => 'Variant',
        'product_id' => 'Product',
        'organization_id' => 'Organization',
        'sku' => 'SKU',
        'ean' => 'EAN',
        'price' => 'Gross price',
        'compare_at_price' => 'Price before discount',
        'weight' => 'Weight (g)',
        'allow_backorder' => 'Sell without stock (backorder)',
    ],
    'variant_price' => [
        'id' => 'Identifier',
        'variant_id' => 'Variant',
        'price' => 'Gross price',
        'starts_at' => 'Valid from',
        'ends_at' => 'Valid until',
        'created_at' => 'Created',
        'updated_at' => 'Updated',
    ],
    'product_image' => [
        'name' => 'File name',
        'product_id' => 'Product',
        'variant_id' => 'Variant',
        'path' => 'Path',
        'width' => 'Width (px)',
        'height' => 'Height (px)',
    ],
    'warehouse' => [
        'name' => 'Name',
        'organization_id' => 'Organization',
        'code' => 'Code',
        'is_sellable' => 'Counts towards storefront stock',
        'is_default' => 'Default warehouse',
    ],
    'stock_level' => [
        'id' => 'Identifier',
        'warehouse_id' => 'Warehouse',
        'variant_id' => 'Variant',
        'quantity' => 'Stock',
        'created_at' => 'Created',
        'updated_at' => 'Updated',
    ],
    'stock_movement' => [
        'id' => 'Identifier',
        'organization_id' => 'Organization',
        'warehouse_id' => 'Warehouse',
        'variant_id' => 'Variant',
        'type' => 'Movement type',
        'quantity' => 'Change',
        'balance' => 'Stock after',
        'reference' => 'Document number',
        'note' => 'Note',
        'transfer_key' => 'Transfer key',
        'created_at' => 'Date',
        'updated_at' => 'Updated',
    ],
    'stock_reservation' => [
        'id' => 'Identifier',
        'organization_id' => 'Organization',
        'variant_id' => 'Variant',
        'quantity' => 'Quantity',
        'holder' => 'Holder',
        'expires_at' => 'Expires',
        'created_at' => 'Created',
        'updated_at' => 'Updated',
    ],
];
