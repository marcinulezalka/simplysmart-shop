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

namespace Simplysmart\Shop\Http\Requests\Admin;

use Illuminate\Validation\Rule;
use Simplysmart\Shop\Models\ShippingMethod;
use Simplysmart\Shop\Shipping\Carriers\Parcel;
use Simplysmart\Shop\Support\Money;

/**
 * Nadanie przesyłki z karty zamówienia: waga w gramach, wymiary w cm, szablon paczkomatu InPost i ubezpieczenie
 * w złotych (formularz podpowiada wagę zamówienia i paczkę metody dostawy) oraz potwierdzenie kolejnej paczki, gdy
 * zamówienie ma już przesyłkę.
 */
final class ShipmentRequest extends AdminFormRequest
{
    /** Potwierdzenie kolejnej paczki do zamówienia, które ma już przesyłkę. */
    public const string ADDITIONAL = 'additional';

    public function additional(): bool
    {
        return $this->boolean(self::ADDITIONAL);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $dimension = ['required', 'integer', 'min:1', 'max:' . ShippingMethodRequest::MAX_DIMENSION];

        return [
            'weight' => ['required', 'integer', 'min:1', 'max:' . ShippingMethodRequest::MAX_WEIGHT],
            'length' => $dimension,
            'width' => $dimension,
            'height' => $dimension,
            'template' => ['nullable', Rule::in(ShippingMethod::PARCEL_TEMPLATES)],
            'insurance' => ['nullable', 'string', 'regex:' . Money::PATTERN],
            self::ADDITIONAL => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return array_map(static fn(string $field): string => text('shop::admin.shipping.parcel_' . $field), array_combine(
            ['weight', 'length', 'width', 'height', 'template', 'insurance'],
            ['weight', 'length', 'width', 'height', 'template', 'insurance'],
        ));
    }

    public function toParcel(): Parcel
    {
        $template = $this->input('template');

        return new Parcel(
            $this->integer('weight'),
            $this->integer('length'),
            $this->integer('width'),
            $this->integer('height'),
            is_string($template) && $template !== '' ? $template : null,
            Money::parse(is_string($insurance = $this->input('insurance')) ? $insurance : null) ?? 0,
        );
    }
}
