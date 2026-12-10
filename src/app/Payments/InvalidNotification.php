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

namespace Simplysmart\Shop\Payments;

/**
 * Powiadomienie o płatności odrzucone: brak lub zły podpis, zła suma kontrolna albo brak wymaganych pól.
 */
final class InvalidNotification extends \RuntimeException {}
