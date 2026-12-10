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

namespace Simplysmart\Shop\Shipping;

use Illuminate\Config\Repository;

/**
 * Config dostaw `shop.shipping` z typami: nadawca przesyłek, konto zwrotu pobrań, klucze InPost (API, organizacja,
 * publiczny token mapy, sandbox), Polkurier i Apaczki oraz dysk etykiet. Pusty klucz — pusty tekst.
 */
final readonly class ShippingSettings
{
    public function __construct(private Repository $config) {}

    public function value(string $key): string
    {
        $value = $this->config->get('shop.shipping.' . $key);

        return is_string($value) ? trim($value) : '';
    }

    public function flag(string $key): bool
    {
        return $this->config->boolean('shop.shipping.' . $key, false);
    }

    public function geowidgetToken(): ?string
    {
        $token = $this->value('inpost.geowidget_token');

        return $token === '' ? null : $token;
    }

    public function labelsDisk(): string
    {
        $disk = $this->value('labels_disk');

        return $disk === '' ? 'local' : $disk;
    }
}
