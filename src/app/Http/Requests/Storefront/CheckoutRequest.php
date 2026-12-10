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

namespace Simplysmart\Shop\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Simplysmart\Polygon\Http\RequestInput;
use Simplysmart\Shop\Cart\CurrentCart;
use Simplysmart\Shop\Customers\AddressRules;
use Simplysmart\Shop\Http\Requests\Account\ProfileRequest;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Orders\CheckoutData;
use Simplysmart\Shop\Storefront\StorefrontContext;

/**
 * Zamówienie z witryny: e-mail (gość; zalogowany klient zamawia na e-mail konta), telefon, adres dostawy (`shipping.*`,
 * odbiorca to kupujący), adres do faktury (`billing.*`) — chyba że ten sam co dostawy (`billing_same`), uwagi,
 * akceptacja regulaminu oraz dostawa (etap 8): metoda (token), płatność przy odbiorze i kod punktu odbioru, oraz prośba o fakturę (etap 9 —
 * nabywca z danych do faktury). Adresy sprawdza Customers\AddressRules.
 */
final class CheckoutRequest extends FormRequest
{
    public const string EMAIL = 'email';

    public const string PHONE = 'phone';

    public const string SHIPPING = 'shipping.';

    public const string BILLING = 'billing.';

    public const string BILLING_SAME = 'billing_same';

    public const string TERMS = 'terms';

    public const string SHIPPING_METHOD = 'shipping_method';

    public const string CASH_ON_DELIVERY = 'cash_on_delivery';

    public const string SHIPPING_POINT = 'shipping_point';

    public const string INVOICE_REQUESTED = 'invoice_requested';

    /** Zgoda na newsletter (zapis z double opt-in po złożeniu zamówienia, etap 10c). */
    public const string NEWSLETTER = 'newsletter';

    /** Kod punktu odbioru (paczkomatu): litery, cyfry i myślniki. */
    public const string POINT_PATTERN = '/^[A-Z0-9][A-Z0-9-]{2,31}$/';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            self::EMAIL => $this->customerEmail() === null ? ['required', 'string', 'email:rfc', 'max:255'] : ['nullable'],
            self::PHONE => ['nullable', 'string', 'max:32', 'regex:' . ProfileRequest::PHONE_PATTERN],
            ...$this->addressRules()->rules(self::SHIPPING),
            self::BILLING_SAME => ['boolean'],
            ...$this->addressRules()->rules(self::BILLING, 'exclude_if:' . self::BILLING_SAME . ',1'),
            Order::NOTES => ['nullable', 'string', 'max:' . Order::NOTES_MAX_LENGTH],
            self::TERMS => ['accepted'],
            self::SHIPPING_METHOD => ['nullable', 'string', 'max:64'],
            self::CASH_ON_DELIVERY => ['boolean'],
            self::INVOICE_REQUESTED => ['boolean'],
            self::NEWSLETTER => ['boolean'],
            self::SHIPPING_POINT => ['nullable', 'string', 'max:32', 'regex:' . self::POINT_PATTERN],
        ];
    }

    /**
     * @return list<\Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $this->addressRules()->check($validator, $this, self::SHIPPING);
            if (! $this->billingSame()) {
                $this->addressRules()->check($validator, $this, self::BILLING);
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...$this->addressRules()->attributes(self::SHIPPING),
            ...$this->addressRules()->attributes(self::BILLING),
            self::EMAIL => text('shop::checkout.email'),
            self::PHONE => text('shop::checkout.phone'),
            Order::NOTES => text('shop::checkout.notes'),
            self::TERMS => text('shop::account.register.terms_attribute'),
            self::SHIPPING_METHOD => text('shop::checkout.shipping_method'),
            self::SHIPPING_POINT => text('shop::checkout.point'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $point = $this->input(self::SHIPPING_POINT);
        if (is_string($point)) {
            $this->merge([self::SHIPPING_POINT => mb_strtoupper(trim($point))]);
        }
    }

    public function toCheckoutData(): CheckoutData
    {
        $shipping = $this->addressRules()->orderAddress($this, self::SHIPPING);

        return new CheckoutData(
            $shipping->name,
            $this->customerEmail() ?? RequestInput::required($this, self::EMAIL),
            RequestInput::text($this, self::PHONE) ?? $shipping->phone,
            $shipping,
            $this->billingSame() ? $shipping : $this->addressRules()->orderAddress($this, self::BILLING),
            RequestInput::text($this, Order::NOTES),
            $this->container->make(StorefrontContext::class)->locale(),
            $this->addressRules()->country($this, self::SHIPPING)?->id,
            RequestInput::text($this, self::SHIPPING_METHOD),
            $this->boolean(self::CASH_ON_DELIVERY),
            RequestInput::text($this, self::SHIPPING_POINT),
            $this->boolean(self::INVOICE_REQUESTED),
        );
    }

    public function billingSame(): bool
    {
        return $this->boolean(self::BILLING_SAME);
    }

    public function authorize(): bool
    {
        return true;
    }

    private function customerEmail(): ?string
    {
        return $this->container->make(CurrentCart::class)->customer()?->email;
    }

    private function addressRules(): AddressRules
    {
        return $this->container->make(AddressRules::class);
    }
}
