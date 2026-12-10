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

use Simplysmart\Shop\Models\ShopAccount;
use Simplysmart\Shop\Models\ShopAdminAccount;
use Simplysmart\Shop\Payments\PaymentEnvironment;

/*
 * Strefy paczki shop na mechanizmie stref polygon (docs/strefy.md paczki polygon). Strefa klientów `shop` ma własne ekrany
 * logowania, bezpieczeństwa konta i maile w wyglądzie sklepu (Tailwind, Emerald & Ink, `shop::auth.*`, `shop::account.*`,
 * `shop::mail.*`), a każde logowanie wymaga kodu z e-maila i PIN-u (bez zaufanych urządzeń, etap 5).
 * Panel `/admiro` loguje się ekranami polygonu w M3, jak cały panel. SHOP_SLUG pusty (`SHOP_SLUG=`) — strefa klientów
 * bez segmentu URL (`/signin`, `/konto`), tylko na środowisku sklepu; domyślnie `sklep`, żeby inne środowiska projektu nie
 * zajmowały ścieżek w katalogu głównym.
 */
$payments = PaymentEnvironment::load(base_path(), is_string($paymentsFile = env('SHOP_PAYMENTS_ENV', PaymentEnvironment::DEFAULT_FILE)) ? $paymentsFile : PaymentEnvironment::DEFAULT_FILE);

return [

    'zone' => [
        'name' => 'shop',
        'slug' => env('SHOP_SLUG', 'sklep'),
        'model' => ShopAccount::class,
        'texts' => 'shop',
        'views' => [
            'login' => 'shop::auth.login',
            'code' => 'shop::auth.code',
            'pin_setup' => 'shop::auth.pin-setup',
            'pin' => 'shop::auth.pin',
            'forgot_pin' => 'shop::auth.forgot-pin',
            'unlock' => 'shop::account.unlock',
            'security' => 'shop::account.security',
        ],
        'mail' => [
            'views' => 'shop::mail',
        ],
        'auth' => [
            'trusted_devices' => ['enabled' => false],
        ],
    ],

    /*
     * Panel sklepu (Providers\ShopAdminServiceProvider): slug `admiro`, ekrany po zalogowaniu pod hashem sesji.
     */
    'admin_zone' => [
        'name' => 'shop_admin',
        'slug' => env('SHOP_ADMIN_SLUG', 'admiro'),
        'url_key' => true,
        'model' => ShopAdminAccount::class,
        'texts' => 'shop',
        'views' => [
            'login' => 'polygon::auth.login',
            'code' => 'polygon::auth.code',
            'pin_setup' => 'polygon::auth.pin-setup',
            'pin' => 'polygon::auth.pin',
            'forgot_pin' => 'polygon::auth.forgot-pin',
            'unlock' => 'polygon::account.unlock',
            'security' => 'polygon::account.security',
        ],
        'mail' => [
            'views' => 'polygon::mail',
        ],
    ],

    /*
     * Katalog (etap 2): języki treści (pierwszy — domyślny; tłumaczenia kategorii i produktów, slug per język) i zdjęcia
     * produktów (Catalog\ProductImages): dysk publiczny, szerokości plików WebP, jakość, limity pliku i wymiarów
     * sprawdzane przed dekodowaniem (GD trzyma cały obraz w pamięci: 5000 × 5000 px to ok. 100 MB).
     */
    'catalog' => [
        'locales' => array_values(array_filter(array_map(trim(...), explode(',', is_string($locales = env('SHOP_LOCALES', 'pl,en')) ? $locales : 'pl,en')))),
        'images' => [
            'disk' => env('SHOP_IMAGES_DISK', 'public'),
            'directory' => 'shop/products',
            'widths' => [400, 800, 1600],
            'quality' => 82,
            'max_kilobytes' => 10240,
            'min_dimension' => 200,
            'max_dimension' => 5000,
        ],
    ],

    /*
     * Magazyn (etap 3, Inventory\InventorySettings): czas życia rezerwacji stanu w minutach (koszyk odnawia ją każdą
     * wizytą i zmianą); wygasłe usuwa `shop:reservations:prune` co 5 minut. Bufor bezpieczeństwa (etap 6): tyle sztuk
     * stanu wariantu nie trafia do dostępności witryny (wyrównania integracji, błędy inwentaryzacji); wariant może mieć
     * własny (`shop_variants.safety_stock`).
     */
    'inventory' => [
        'reservation_minutes' => 30,
        'safety_stock' => is_numeric($safetyStock = env('SHOP_SAFETY_STOCK', 0)) ? (int) $safetyStock : 0,
    ],

    /*
     * Konta klientów (etap 5): slug strony witryny z regulaminem w zgodzie rejestracji i zamówienia (Customers\LegalLinks).
     */
    'account' => [
        'terms_page' => env('SHOP_TERMS_PAGE', 'regulamin'),
    ],

    /*
     * Zwroty (etap 10a, Returns\OrderReturns): klient zgłasza zwrot przez `days` dni od złożenia zamówienia (ustawowe
     * 14 dni liczy się od odbioru — zapas na dostawę).
     */
    'returns' => [
        'days' => 30,
    ],

    /*
     * Koszyk (etap 6): koszyk bez zmian dłużej niż `lifetime_days` dni usuwa `shop:carts:prune` (codziennie).
     */
    'cart' => [
        'lifetime_days' => 30,
    ],

    /*
     * Płatności (etap 7, Payments\PaymentSettings): klucze Tpay tylko z osobnego pliku `.env.payments` (Payments\
     * PaymentEnvironment; `TPAY_CLIENT_ID`, `TPAY_CLIENT_SECRET`, `TPAY_SECURITY_CODE` — kod bezpieczeństwa powiadomień,
     * `TPAY_SANDBOX`). Bez kluczy zamówienia nie mają płatności online. Nieopłacone zamówienie anuluje
     * `shop:orders:cancel-unpaid` po `cancel_after_hours` godzinach.
     */
    'payments' => [
        'cancel_after_hours' => 24,
        'tpay' => [
            'client_id' => $payments['TPAY_CLIENT_ID'] ?? null,
            'client_secret' => $payments['TPAY_CLIENT_SECRET'] ?? null,
            'security_code' => $payments['TPAY_SECURITY_CODE'] ?? null,
            'sandbox' => in_array(strtolower($payments['TPAY_SANDBOX'] ?? 'false'), ['1', 'true', 'yes', 'on'], true),
        ],
    ],

    /*
     * Dostawy (etap 8, Shipping\ShippingSettings): klucze przewoźników z tego samego osobnego pliku kluczy co płatności
     * (`.env.payments`): InPost (`INPOST_API_TOKEN`, `INPOST_ORGANIZATION_ID`, `INPOST_GEOWIDGET_TOKEN` — publiczny
     * token mapy paczkomatów, `INPOST_SANDBOX`), Polkurier (`POLKURIER_LOGIN`, `POLKURIER_TOKEN`, `POLKURIER_SANDBOX`),
     * Apaczka (`APACZKA_APP_ID`, `APACZKA_APP_SECRET`), konto zwrotu pobrań (`COD_BANK_ACCOUNT`). Nadawca przesyłek
     * (adres sklepu) — zwykłe zmienne `SHOP_SENDER_*` w `.env`.
     */
    'shipping' => [
        'sender' => [
            'name' => env('SHOP_SENDER_NAME'),
            'person' => env('SHOP_SENDER_PERSON'),
            'street' => env('SHOP_SENDER_STREET'),
            'building' => env('SHOP_SENDER_BUILDING'),
            'postal_code' => env('SHOP_SENDER_POSTAL_CODE'),
            'city' => env('SHOP_SENDER_CITY'),
            'country' => env('SHOP_SENDER_COUNTRY', 'PL'),
            'phone' => env('SHOP_SENDER_PHONE'),
            'email' => env('SHOP_SENDER_EMAIL'),
        ],
        'cod_bank_account' => $payments['COD_BANK_ACCOUNT'] ?? null,
        'inpost' => [
            'token' => $payments['INPOST_API_TOKEN'] ?? null,
            'organization_id' => $payments['INPOST_ORGANIZATION_ID'] ?? null,
            'geowidget_token' => $payments['INPOST_GEOWIDGET_TOKEN'] ?? null,
            'sandbox' => in_array(strtolower($payments['INPOST_SANDBOX'] ?? 'false'), ['1', 'true', 'yes', 'on'], true),
        ],
        'polkurier' => [
            'login' => $payments['POLKURIER_LOGIN'] ?? null,
            'token' => $payments['POLKURIER_TOKEN'] ?? null,
            'sandbox' => in_array(strtolower($payments['POLKURIER_SANDBOX'] ?? 'false'), ['1', 'true', 'yes', 'on'], true),
        ],
        'apaczka' => [
            'app_id' => $payments['APACZKA_APP_ID'] ?? null,
            'app_secret' => $payments['APACZKA_APP_SECRET'] ?? null,
        ],
        'labels_disk' => env('SHOP_LABELS_DISK', 'local'),
    ],

    /*
     * Feedy produktowe (etap 10d, Http\Controllers\Storefront\FeedController): marka w ofertach (pusta — nazwa
     * organizacji sklepu) i czas życia feedu w pamięci podręcznej w sekundach.
     */
    'feeds' => [
        'brand' => env('SHOP_FEED_BRAND'),
        'ttl' => 3600,
    ],

    /*
     * Witryna sklepu na `/` (routes/root.php, po trasach aplikacji) — tylko na środowisku sklepu (SHOP_STOREFRONT=true):
     * katalog organizacji o tokenie SHOP_ORGANIZATION (Storefront\StorefrontContext), produkty na stronie listy.
     */
    'storefront' => [
        'enabled' => (bool) env('SHOP_STOREFRONT', false),
        'organization' => env('SHOP_ORGANIZATION'),
        'per_page' => 24,
    ],

];
