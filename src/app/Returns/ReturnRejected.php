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

namespace Simplysmart\Shop\Returns;

/**
 * Zwrotu nie można zgłosić albo zmienić: zamówienie poza terminem, bez sztuk do zwrotu, niedozwolona zmiana stanu
 * albo odmowa zwrotu pieniędzy. Komunikat idzie do formularza.
 */
final class ReturnRejected extends \DomainException {}
