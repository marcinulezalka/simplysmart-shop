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
        'overview' => 'Przegląd',
        'catalog' => 'Katalog',
    ],
    'sections' => [
        'dashboard' => [
            'label' => 'Pulpit',
            'description' => 'Start panelu sklepu.',
        ],
        'categories' => [
            'label' => 'Kategorie',
            'description' => 'Drzewo kategorii z treścią i SEO w językach sklepu.',
        ],
        'features' => [
            'label' => 'Cechy',
            'description' => 'Cechy produktów i ich wartości: filtry witryny i warianty.',
        ],
        'products' => [
            'label' => 'Produkty',
            'description' => 'Kartoteki, warianty z cenami i zdjęcia.',
        ],
    ],
    'organization' => [
        'label' => 'Sklep',
        'none' => 'Konto nie należy do żadnej organizacji, więc nie ma katalogu. Poproś właściciela o dostęp.',
        'switch' => 'Przełącz',
        'current' => 'bieżąca',
    ],
    'fields' => [
        'name' => 'Nazwa',
        'working_name' => 'Nazwa robocza (panel)',
        'sort_order' => 'Kolejność',
        'is_active' => 'Widoczna na witrynie',
        'content' => 'Treść — :locale',
        'no_parent' => 'Brak (kategoria główna)',
        'code_hint' => 'Małe litery, cyfry i myślniki; puste — z nazwy.',
        'slug_hint' => 'Puste — z nazwy.',
    ],
    'actions' => [
        'add' => 'Dodaj',
        'edit' => 'Zmień',
        'save' => 'Zapisz',
        'delete' => 'Usuń',
    ],
    'categories' => [
        'lead' => 'Kategorie porządkują katalog na witrynie. Nazwa robocza jest tylko w panelu; nazwa, adres i SEO w każdym języku sklepu.',
        'create' => 'Nowa kategoria',
        'count' => 'Kategorie: :count',
        'empty' => 'Nie ma jeszcze kategorii.',
        'hidden' => 'ukryta',
        'created' => 'Dodano kategorię „:name”.',
        'updated' => 'Zapisano kategorię „:name”.',
        'deleted' => 'Usunięto kategorię „:name”.',
        'parent_cycle' => 'Kategorii nie można umieścić w niej samej ani w jej podkategorii.',
        'parent_missing' => 'Wybrana kategoria nadrzędna nie istnieje.',
        'has_children' => 'Najpierw usuń albo przenieś podkategorie.',
    ],
    'features' => [
        'lead' => 'Cechy opisują produkty. Cecha „rozróżnia warianty” (np. rozmiar, kolor) tworzy warianty produktu, pozostałe opisują cały produkt; „filtr” pokazuje ją na liście kategorii.',
        'create' => 'Nowa cecha',
        'count' => 'Cechy: :count',
        'empty' => 'Nie ma jeszcze cech.',
        'values' => 'Wartości',
        'no_values' => 'Brak wartości.',
        'add_value' => 'Dodaj wartość',
        'filterable' => 'filtr',
        'variant_axis' => 'warianty',
        'color' => 'Kolor próbnika',
        'created' => 'Dodano cechę „:name”.',
        'updated' => 'Zapisano cechę „:name”.',
        'deleted' => 'Usunięto cechę „:name”.',
        'value_created' => 'Dodano wartość „:name”.',
        'value_updated' => 'Zapisano wartość „:name”.',
        'value_deleted' => 'Usunięto wartość „:name”.',
        'in_use' => 'Wartości tej cechy są przypisane do produktów — najpierw je zdejmij.',
        'value_in_use' => 'Ta wartość jest przypisana do produktów — najpierw ją zdejmij.',
    ],
];
