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
        'subject' => 'Zamówienie :number',
        'greeting' => 'Dzień dobry :name,',
        'lead' => 'dziękujemy za zamówienie :number. Poniżej jego podsumowanie.',
        'subtotal' => 'Produkty',
        'discount' => 'Rabat (:code)',
        'total' => 'Do zapłaty',
        'shipping' => 'Adres dostawy',
        'billing' => 'Dane do faktury',
        'payment_later' => 'Skontaktujemy się w sprawie zapłaty i dostawy.',
        'open' => 'Zobacz zamówienie',
        'pay' => 'Zapłać za zamówienie',
        'pay_until' => 'Zamówienie czeka na płatność do :date — potem zostanie anulowane.',
        'cash_on_delivery' => 'za pobraniem',
        'cod_info' => 'Za zamówienie zapłacisz przy odbiorze.',
    ],
    'shipment_sent' => [
        'subject' => 'Zamówienie :number wysłane',
        'greeting' => 'Dzień dobry :name,',
        'lead' => 'zamówienie :number jest w drodze (:method). Numer przesyłki:',
        'track' => 'Śledź przesyłkę',
        'returns' => 'Zwrot możesz zgłosić do :date.',
        'return_link' => 'Zgłoś zwrot',
    ],
    'order_cancelled' => [
        'subject' => 'Zamówienie :number anulowane',
        'greeting' => 'Dzień dobry :name,',
        'lead' => 'nie otrzymaliśmy płatności za zamówienie :number w terminie, więc zostało anulowane.',
        'again' => 'Jeśli nadal chcesz te produkty, złóż zamówienie ponownie.',
    ],
    'order_invoice' => [
        'subject' => 'Faktura :number do zamówienia :order',
        'correction_subject' => 'Faktura korygująca :number do zamówienia :order',
        'greeting' => 'Dzień dobry :name,',
        'lead' => 'w załączniku przesyłamy fakturę :number do zamówienia :order.',
        'correction_lead' => 'w załączniku przesyłamy fakturę korygującą :number do anulowanego zamówienia :order.',
        'attachment' => 'Fakturę znajdziesz też w zamówieniu na swoim koncie.',
    ],
    'return_updated' => [
        'subject' => 'Zwrot :number — :status',
        'greeting' => 'Dzień dobry :name,',
        'status' => 'zwrot :number: :status.',
        'next' => [
            'requested' => 'Sprawdzimy zgłoszenie i napiszemy, gdy je przyjmiemy.',
            'accepted' => 'Odeślij produkty na adres sklepu — pieniądze (:amount) zwrócimy, gdy paczka dotrze.',
            'received' => 'Paczka dotarła. Zwrot :amount zlecimy w ciągu kilku dni.',
            'refunded' => 'Zwróciliśmy :amount.',
            'rejected' => 'Nie możemy przyjąć tego zwrotu.',
        ],
    ],
    'newsletter_confirm' => [
        'subject' => 'Potwierdź zapis na newsletter',
        'lead' => 'Kliknij, żeby potwierdzić zapis na newsletter.',
        'action' => 'Potwierdzam zapis',
        'ignore' => 'Odnośnik jest ważny :days dni. Jeśli to nie Ty, zignoruj tę wiadomość — bez potwierdzenia nic więcej nie wyślemy.',
    ],
];
