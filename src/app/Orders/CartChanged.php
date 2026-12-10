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

namespace Simplysmart\Shop\Orders;

/**
 * Koszyk zmienił się przed złożeniem zamówienia (towaru ubyło, produkt zniknął z witryny albo koszyk jest pusty):
 * klient wraca do koszyka, żeby zobaczyć nowe ilości przed zapłatą.
 */
final class CartChanged extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Koszyk zmienił się przed złożeniem zamówienia.');
    }
}
