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

namespace Simplysmart\Shop\Http\Controllers\Account;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Shop\Customers\AddressBook;
use Simplysmart\Shop\Customers\CountryOptions;
use Simplysmart\Shop\Customers\CurrentCustomer;
use Simplysmart\Shop\Http\Requests\Account\AddressRequest;
use Simplysmart\Shop\Models\CustomerAddress;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Książka adresów klienta (`shop.addresses.*`): lista z adresami domyślnymi do dostawy i do faktury, dodanie (najwyżej
 * AddressBook::LIMIT), zmiana w rozwijanym formularzu i usunięcie (Customers\AddressBook). Cudzy adres — 404.
 */
final readonly class AddressController
{
    public const string INDEX = 'shop.addresses.index';

    public function __construct(
        private CurrentCustomer $customer,
        private AddressBook $addresses,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function index(CountryOptions $countries): View
    {
        return $this->views->make('shop::account.addresses', [
            'addresses' => $this->addresses->all($this->customer->get()),
            'countries' => $countries->all(),
            'defaultCountry' => $countries->default(),
            'limit' => AddressBook::LIMIT,
        ]);
    }

    /**
     * @throws ValidationException gdy konto ma już AddressBook::LIMIT adresów
     */
    public function store(AddressRequest $request): RedirectResponse
    {
        $account = $this->customer->get();

        if ($this->addresses->count($account) >= AddressBook::LIMIT) {
            throw ValidationException::withMessages(['address' => text('shop::account.addresses.limit', ['limit' => AddressBook::LIMIT])]);
        }

        $this->addresses->save($account, new CustomerAddress(), $request->toAddressData());

        return $this->back(text('shop::account.addresses.created'));
    }

    public function update(AddressRequest $request, string $address): RedirectResponse
    {
        $account = $this->customer->get();
        $this->addresses->save($account, $this->find($address), $request->toAddressData());

        return $this->back(text('shop::account.addresses.updated'));
    }

    public function destroy(string $address): RedirectResponse
    {
        $account = $this->customer->get();
        $this->addresses->delete($account, $this->find($address));

        return $this->back(text('shop::account.addresses.deleted'));
    }

    private function find(string $token): CustomerAddress
    {
        return $this->addresses->find($this->customer->get(), $token) ?? throw new NotFoundHttpException();
    }

    private function back(string $message): RedirectResponse
    {
        return $this->redirect->route(self::INDEX)->with(StatusMessage::KEY, $message);
    }
}
