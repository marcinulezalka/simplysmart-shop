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
    'groups' => [
        'overview' => 'Overview',
        'catalog' => 'Catalog',
    ],
    'sections' => [
        'dashboard' => [
            'label' => 'Dashboard',
            'description' => 'Shop panel start.',
        ],
        'categories' => [
            'label' => 'Categories',
            'description' => 'Category tree with content and SEO in the shop languages.',
        ],
        'features' => [
            'label' => 'Features',
            'description' => 'Product features and their values: storefront filters and variants.',
        ],
        'products' => [
            'label' => 'Products',
            'description' => 'Product records, variants with prices and photos.',
        ],
    ],
    'organization' => [
        'label' => 'Shop',
        'none' => 'This account does not belong to any organization, so it has no catalog. Ask the owner for access.',
        'switch' => 'Switch',
        'current' => 'current',
    ],
    'fields' => [
        'name' => 'Name',
        'working_name' => 'Working name (panel)',
        'sort_order' => 'Order',
        'is_active' => 'Visible on the storefront',
        'content' => 'Content — :locale',
        'no_parent' => 'None (top-level category)',
        'code_hint' => 'Lowercase letters, digits and hyphens; empty — from the name.',
        'slug_hint' => 'Empty — from the name.',
    ],
    'actions' => [
        'add' => 'Add',
        'edit' => 'Edit',
        'save' => 'Save',
        'delete' => 'Delete',
    ],
    'categories' => [
        'lead' => 'Categories organise the storefront catalog. The working name is panel-only; name, address and SEO are set per shop language.',
        'create' => 'New category',
        'count' => 'Categories: :count',
        'empty' => 'No categories yet.',
        'hidden' => 'hidden',
        'created' => 'Category “:name” added.',
        'updated' => 'Category “:name” saved.',
        'deleted' => 'Category “:name” deleted.',
        'parent_cycle' => 'A category cannot be placed inside itself or its subcategory.',
        'parent_missing' => 'The selected parent category does not exist.',
        'has_children' => 'Delete or move the subcategories first.',
    ],
    'features' => [
        'lead' => 'Features describe products. A feature that “distinguishes variants” (e.g. size, colour) creates product variants, others describe the whole product; “filter” shows it on category listings.',
        'create' => 'New feature',
        'count' => 'Features: :count',
        'empty' => 'No features yet.',
        'values' => 'Values',
        'no_values' => 'No values.',
        'add_value' => 'Add value',
        'filterable' => 'filter',
        'variant_axis' => 'variants',
        'color' => 'Swatch colour',
        'created' => 'Feature “:name” added.',
        'updated' => 'Feature “:name” saved.',
        'deleted' => 'Feature “:name” deleted.',
        'value_created' => 'Value “:name” added.',
        'value_updated' => 'Value “:name” saved.',
        'value_deleted' => 'Value “:name” deleted.',
        'in_use' => 'Values of this feature are assigned to products — remove them first.',
        'value_in_use' => 'This value is assigned to products — remove it first.',
    ],
];
