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
    'save' => 'Save',
    'nav' => [
        'label' => 'Account menu',
        'dashboard' => 'Dashboard',
        'profile' => 'Profile',
        'addresses' => 'Addresses',
        'security' => 'Security',
    ],
    'register' => [
        'title' => 'Create an account',
        'intro' => 'No password: every sign-in sends a code to your e-mail, then asks for the PIN you are about to set.',
        'name' => 'Full name',
        'email' => 'E-mail address',
        'terms_before' => 'I accept the',
        'terms' => 'terms of sale',
        'terms_and' => 'and the',
        'privacy' => 'privacy policy',
        'terms_attribute' => 'terms acceptance',
        'submit' => 'Create account and send the code',
        'have_account' => 'Already have an account?',
        'no_account' => 'No account yet?',
        'link' => 'Create one',
    ],
    'dashboard' => [
        'title' => 'Hello, :name',
        'lead' => 'Your details, shipping and billing addresses, and account security.',
        'edit_profile' => 'Edit details',
        'no_address' => 'No address set.',
        'manage_addresses' => 'Address book (:count)',
        'orders' => 'Orders',
        'orders_soon' => 'Your order history will appear here after your first purchase.',
    ],
    'profile' => [
        'lead' => 'Your full name and a contact phone for orders.',
        'email_hint' => 'This is your sign-in address — we send codes to it.',
        'saved' => 'Profile saved.',
    ],
    'addresses' => [
        'lead' => 'Shipping and billing addresses. The defaults are suggested in the cart.',
        'empty' => 'You have no addresses yet.',
        'create' => 'New address',
        'add' => 'Add address',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'default_shipping' => 'Default for shipping',
        'default_billing' => 'Default for billing',
        'company_hint' => 'Company and tax ID only for a company invoice — enter both or neither.',
        'tax_id_short' => 'Tax ID',
        'tax_id_invalid' => 'Invalid tax ID — check the digits.',
        'postal_code_invalid' => 'Postal code in the 00-000 format.',
        'country_missing' => 'Choose a country from the list.',
        'limit' => 'You can have at most :limit addresses.',
        'created' => 'Address added.',
        'updated' => 'Address saved.',
        'deleted' => 'Address deleted.',
    ],
    'security' => [
        'lead' => 'You sign in with an e-mail code and a PIN. Change your PIN, add a backup e-mail and sign out other devices here.',
    ],
];
