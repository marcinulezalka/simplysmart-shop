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
    'save' => 'Zapisz',
    'nav' => [
        'orders' => 'Zamówienia',
        'label' => 'Menu konta',
        'dashboard' => 'Pulpit',
        'profile' => 'Profil',
        'addresses' => 'Adresy',
        'security' => 'Bezpieczeństwo',
    ],
    'register' => [
        'title' => 'Załóż konto',
        'intro' => 'Bez hasła: przy każdym logowaniu wyślemy kod na Twój e-mail, a potem poprosimy o PIN, który ustawisz za chwilę.',
        'name' => 'Imię i nazwisko',
        'email' => 'Adres e-mail',
        'terms_before' => 'Akceptuję',
        'terms' => 'regulamin sklepu',
        'terms_and' => 'i',
        'privacy' => 'politykę prywatności',
        'terms_attribute' => 'akceptacja regulaminu',
        'submit' => 'Załóż konto i wyślij kod',
        'have_account' => 'Masz już konto?',
        'no_account' => 'Nie masz konta?',
        'link' => 'Załóż konto',
    ],
    'dashboard' => [
        'title' => 'Witaj, :name',
        'lead' => 'Twoje dane, adresy do dostawy i do faktury oraz bezpieczeństwo konta.',
        'edit_profile' => 'Zmień dane',
        'no_address' => 'Nie ustawiono adresu.',
        'manage_addresses' => 'Książka adresów (:count)',
        'orders' => 'Zamówienia',
        'all_orders' => 'Wszystkie zamówienia (:count)',
    ],
    'profile' => [
        'lead' => 'Imię i nazwisko oraz telefon kontaktowy do zamówień.',
        'email_hint' => 'To adres logowania — na niego wysyłamy kody.',
        'saved' => 'Zapisano profil.',
    ],
    'addresses' => [
        'lead' => 'Adresy do dostawy i do faktury. Domyślne podpowiemy w koszyku.',
        'empty' => 'Nie masz jeszcze adresów.',
        'create' => 'Nowy adres',
        'add' => 'Dodaj adres',
        'edit' => 'Zmień',
        'delete' => 'Usuń',
        'default_shipping' => 'Domyślny do dostawy',
        'default_billing' => 'Domyślny do faktury',
        'company_hint' => 'Firma i NIP tylko do faktury firmowej — podaj oba albo żadne.',
        'tax_id_short' => 'NIP',
        'tax_id_invalid' => 'Nieprawidłowy NIP — sprawdź cyfry.',
        'postal_code_invalid' => 'Kod pocztowy w formacie 00-000.',
        'country_missing' => 'Wybierz kraj z listy.',
        'limit' => 'Możesz mieć najwyżej :limit adresów.',
        'created' => 'Dodano adres.',
        'updated' => 'Zapisano adres.',
        'deleted' => 'Usunięto adres.',
    ],
    'security' => [
        'lead' => 'Logujesz się kodem z e-maila i PIN-em. Tu zmienisz PIN, dodasz zapasowy e-mail i wylogujesz inne urządzenia.',
    ],
];
