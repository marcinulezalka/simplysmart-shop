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
        'name' => 'Nazwa robocza',
        'parent_id' => 'Kategoria nadrzędna',
        'organization_id' => 'Organizacja',
    ],
    'category_translation' => [
        'name' => 'Nazwa',
        'category_id' => 'Kategoria',
        'organization_id' => 'Organizacja',
        'locale' => 'Język',
        'slug' => 'Adres (slug)',
        'description' => 'Opis',
        'seo_title' => 'Tytuł SEO',
        'seo_description' => 'Opis SEO',
    ],
    'feature' => [
        'name' => 'Nazwa robocza',
        'organization_id' => 'Organizacja',
        'code' => 'Kod',
        'is_filterable' => 'Filtr na witrynie',
        'is_variant_axis' => 'Rozróżnia warianty',
    ],
    'feature_value' => [
        'name' => 'Nazwa robocza',
        'feature_id' => 'Cecha',
        'code' => 'Kod',
        'color' => 'Kolor',
    ],
    'product' => [
        'name' => 'Nazwa robocza',
        'organization_id' => 'Organizacja',
        'tax_rate_id' => 'Stawka VAT',
        'category_id' => 'Kategoria główna',
        'status' => 'Stan',
    ],
    'product_translation' => [
        'name' => 'Nazwa',
        'product_id' => 'Produkt',
        'organization_id' => 'Organizacja',
        'locale' => 'Język',
        'slug' => 'Adres (slug)',
        'short_description' => 'Krótki opis',
        'description' => 'Opis',
        'seo_title' => 'Tytuł SEO',
        'seo_description' => 'Opis SEO',
    ],
    'variant' => [
        'name' => 'Wariant',
        'product_id' => 'Produkt',
        'organization_id' => 'Organizacja',
        'sku' => 'SKU',
        'ean' => 'EAN',
        'price' => 'Cena brutto',
        'compare_at_price' => 'Cena przed obniżką',
        'weight' => 'Waga (g)',
        'allow_backorder' => 'Sprzedaż bez stanu (na zamówienie)',
    ],
    'variant_price' => [
        'id' => 'Identyfikator',
        'variant_id' => 'Wariant',
        'price' => 'Cena brutto',
        'starts_at' => 'Obowiązuje od',
        'ends_at' => 'Obowiązuje do',
        'created_at' => 'Utworzono',
        'updated_at' => 'Zmieniono',
    ],
    'product_image' => [
        'name' => 'Nazwa pliku',
        'product_id' => 'Produkt',
        'variant_id' => 'Wariant',
        'path' => 'Ścieżka',
        'width' => 'Szerokość (px)',
        'height' => 'Wysokość (px)',
    ],
    'warehouse' => [
        'name' => 'Nazwa',
        'organization_id' => 'Organizacja',
        'code' => 'Kod',
        'is_sellable' => 'Liczy się do stanu witryny',
        'is_default' => 'Magazyn domyślny',
    ],
    'stock_level' => [
        'id' => 'Identyfikator',
        'warehouse_id' => 'Magazyn',
        'variant_id' => 'Wariant',
        'quantity' => 'Stan',
        'created_at' => 'Utworzono',
        'updated_at' => 'Zmieniono',
    ],
    'stock_movement' => [
        'id' => 'Identyfikator',
        'organization_id' => 'Organizacja',
        'warehouse_id' => 'Magazyn',
        'variant_id' => 'Wariant',
        'type' => 'Rodzaj ruchu',
        'quantity' => 'Zmiana',
        'balance' => 'Stan po ruchu',
        'reference' => 'Numer dokumentu',
        'note' => 'Notatka',
        'transfer_key' => 'Klucz przesunięcia',
        'created_at' => 'Data',
        'updated_at' => 'Zmieniono',
    ],
    'stock_reservation' => [
        'id' => 'Identyfikator',
        'organization_id' => 'Organizacja',
        'variant_id' => 'Wariant',
        'quantity' => 'Ilość',
        'holder' => 'Posiadacz',
        'expires_at' => 'Wygasa',
        'created_at' => 'Utworzono',
        'updated_at' => 'Zmieniono',
    ],
    'page' => [
        'name' => 'Nazwa robocza',
        'organization_id' => 'Organizacja',
        'is_default' => 'Strona główna',
        'is_active' => 'Opublikowana',
    ],
    'page_translation' => [
        'name' => 'Tytuł',
        'page_id' => 'Strona',
        'organization_id' => 'Organizacja',
        'locale' => 'Język',
        'slug' => 'Adres (slug)',
        'description' => 'Wstęp',
        'seo_title' => 'Tytuł SEO',
        'seo_description' => 'Opis SEO',
    ],
    'page_section' => [
        'name' => 'Opis roboczy',
        'page_id' => 'Strona',
        'organization_id' => 'Organizacja',
        'type' => 'Rodzaj sekcji',
        'style' => 'Wygląd',
        'category_id' => 'Kategoria',
        'item_limit' => 'Liczba pozycji',
        'product_sort' => 'Sortowanie produktów',
        'link_url' => 'Adres przycisku',
        'content' => 'Teksty',
        'items' => 'Wyróżniki',
    ],
    'footer_column' => [
        'name' => 'Nagłówek',
        'organization_id' => 'Organizacja',
    ],
    'footer_link' => [
        'name' => 'Etykieta',
        'footer_column_id' => 'Kolumna stopki',
        'organization_id' => 'Organizacja',
        'page_id' => 'Strona witryny',
        'url' => 'Adres',
    ],
];
