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
        'draft' => 'Szkic',
        'published' => 'Opublikowany',
        'archived' => 'Wycofany',
    ],
    'stock_movement_type' => [
        'receipt' => 'Przyjęcie',
        'issue' => 'Wydanie',
        'adjustment' => 'Korekta (inwentaryzacja)',
        'transfer_out' => 'Przesunięcie — wydanie',
        'transfer_in' => 'Przesunięcie — przyjęcie',
        'sale' => 'Sprzedaż',
        'cancellation' => 'Zwrot z anulowanego zamówienia',
        'customer_return' => 'Zwrot od klienta',
    ],
    'section_type' => [
        'hero' => 'Baner główny',
        'category-tiles' => 'Kafle kategorii',
        'product-grid' => 'Produkty',
        'promo' => 'Promocja',
        'trust-bar' => 'Wyróżniki',
        'rich-text' => 'Tekst',
    ],
    'section_type_hint' => [
        'hero' => 'Używa: nagłówka, tekstu, przycisku (napis i adres) i wyglądu.',
        'category-tiles' => 'Używa: kategorii (jej podkategorie; puste — kategorie główne), liczby pozycji, nagłówka i odnośnika.',
        'product-grid' => 'Używa: kategorii (z podkategoriami; puste — cały katalog), liczby pozycji, sortowania, nagłówka i odnośnika.',
        'promo' => 'Używa: nagłówka, tekstu, przycisku (napis i adres) i wyglądu.',
        'trust-bar' => 'Używa: wyróżników (ikona, tytuł, podpis) i opcjonalnego nagłówka.',
        'rich-text' => 'Używa: nagłówka i tekstu w Markdown.',
    ],
    'section_style' => [
        'brand' => 'Zielone tło',
        'dark' => 'Ciemne tło',
        'light' => 'Jasne tło',
    ],
    'icon' => [
        'truck-delivery' => 'Dostawa',
        'arrow-back-up' => 'Zwroty',
        'shield-check' => 'Bezpieczeństwo',
        'headset' => 'Wsparcie',
        'credit-card' => 'Płatności',
        'gift' => 'Prezent',
        'discount' => 'Rabat',
        'star' => 'Gwiazdka',
        'leaf' => 'Ekologia',
    ],
    'order_status' => [
        'placed' => 'Złożone',
        'processing' => 'W realizacji',
        'completed' => 'Zrealizowane',
        'cancelled' => 'Anulowane',
    ],
    'discount_type' => [
        'percent' => 'Procent',
        'amount' => 'Kwota',
        'free_shipping' => 'Darmowa dostawa',
    ],
    'payment_status' => [
        'pending' => 'Rozpoczęta',
        'paid' => 'Opłacona',
        'failed' => 'Nieudana',
        'refunded' => 'Zwrócona',
        'refund_failed' => 'Zwrot nieudany — zwróć ręcznie w panelu Tpay',
    ],
    'shipping_carrier' => [
        'manual' => 'Bez integracji',
        'inpost_locker' => 'InPost Paczkomat',
        'inpost_courier' => 'InPost Kurier',
        'polkurier' => 'Polkurier',
        'apaczka' => 'Apaczka',
    ],
    'shipment_status' => [
        'created' => 'Utworzona',
        'confirmed' => 'Potwierdzona',
        'cancelled' => 'Anulowana',
    ],
    'return_status' => [
        'requested' => 'Zgłoszony',
        'accepted' => 'Przyjęty — czekamy na paczkę',
        'received' => 'Towar dotarł',
        'refunded' => 'Pieniądze zwrócone',
        'rejected' => 'Odrzucony',
    ],
    'return_reason' => [
        'withdrawal' => 'Odstąpienie od umowy',
        'damaged' => 'Uszkodzony produkt',
        'wrong_item' => 'Nie ten produkt',
        'other' => 'Inny powód',
    ],
    'subscriber_status' => [
        'pending' => 'Czeka na potwierdzenie',
        'confirmed' => 'Potwierdzony',
        'unsubscribed' => 'Wypisany',
    ],
    'campaign_status' => [
        'draft' => 'Szkic',
        'sending' => 'Wysyłka',
        'sent' => 'Wysłana',
    ],
];
