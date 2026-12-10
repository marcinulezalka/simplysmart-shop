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

namespace Simplysmart\Shop\Shipping\Carriers;

/**
 * Przewoźnik odrzucił żądanie albo nie odpowiedział; komunikat (bez kluczy) idzie do panelu.
 */
final class CarrierFailed extends \RuntimeException {}
