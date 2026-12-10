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
    'no_point' => 'Zamówienie nie ma punktu odbioru (paczkomatu).',
    'label_not_ready' => 'Etykieta nie jest jeszcze gotowa — przewoźnik potwierdza przesyłkę. Odśwież za chwilę.',
    'not_configured' => 'Brak kluczy :carrier w pliku kluczy (.env.payments).',
    'no_connection' => 'Brak połączenia z :carrier. Spróbuj ponownie.',
    'no_sender' => 'Uzupełnij dane nadawcy (SHOP_SENDER_* w .env).',
    'no_service' => 'Metoda dostawy nie ma usługi przewoźnika (kod przewoźnika Polkurier albo numer usługi Apaczki).',
    'no_cod_account' => 'Brak konta do zwrotu pobrań (COD_BANK_ACCOUNT w pliku kluczy).',
    'cannot_ship' => 'Tego zamówienia nie można nadać: musi być opłacone albo za pobraniem, nieanulowane, z metodą przewoźnika.',
    'already_shipped' => 'Zamówienie ma już przesyłkę. Żeby nadać kolejną paczkę, zaznacz „Kolejna paczka”.',
];
