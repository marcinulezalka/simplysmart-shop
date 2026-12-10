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
    'title' => 'Zwrot z zamówienia :number',
    'lead' => 'Wybierz produkty i liczbę sztuk do zwrotu. Po przyjęciu zgłoszenia odeślij paczkę — pieniądze zwrócimy, gdy do nas dotrze.',
    'deadline' => 'Zwrot możesz zgłosić do :date.',
    'items' => 'Produkty',
    'ordered' => 'zamówione: :ordered, do zwrotu: :left',
    'reason' => 'Powód zwrotu',
    'note' => 'Uwagi',
    'bank_account' => 'Numer konta do zwrotu pieniędzy',
    'how' => 'Pieniądze zwrócimy na kartę lub konto, z którego płaciłeś (przy pobraniu — na podane konto). Koszt dostawy zwracamy, gdy odsyłasz całe zamówienie.',
    'submit' => 'Zgłoś zwrot',
    'start' => 'Zwróć produkty',
    'list' => 'Zwroty',
    'created' => 'Zgłoszono zwrot :number. Potwierdzenie wysłaliśmy e-mailem.',
    'not_returnable' => 'Tego zamówienia nie można już zwrócić.',
    'nothing' => 'Wybierz co najmniej jedną sztukę do zwrotu.',
    'too_many' => 'Wybrano więcej sztuk, niż można zwrócić.',
    'bank_account_required' => 'Podaj numer konta — zamówienie było płatne przy odbiorze.',
    'wrong_status' => 'Ten zwrot nie może teraz przejść do tego kroku.',
    'refund_failed' => 'Tpay odrzucił zwrot pieniędzy — spróbuj ponownie albo zwróć ręcznie w panelu Tpay.',
    'correction_reason' => 'Zwrot :number',
];
