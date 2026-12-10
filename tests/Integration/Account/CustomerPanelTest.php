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

namespace Simplysmart\Shop\Tests\Integration\Account;

use Simplysmart\Shop\Models\CustomerAddress;
use Simplysmart\Shop\Models\ShopAccount;
use Simplysmart\Shop\Support\TaxId;

/**
 * Panel klienta: profil, książka adresów (pierwszy adres domyślny w obu rolach, jedna rola domyślna na konto, przejęcie
 * roli po usunięciu, cudzy adres — 404), walidacja NIP-u i kodu pocztowego oraz ekran bezpieczeństwa w wyglądzie sklepu.
 */
class CustomerPanelTest extends AccountTestCase
{
    private ShopAccount $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $account = $this->zoneAccount('klient@example.com', 'Kasia Klient');
        $this->assertInstanceOf(ShopAccount::class, $account);
        $this->customer = $account;
        $this->signInCode($account);
        $this->post(route('shop.auth.pin-setup.store'), ['pin' => self::PIN, 'pin_confirmation' => self::PIN]);
    }

    public function test_the_profile_saves_name_and_phone(): void
    {
        $this->put(route('shop.profile.update'), ['name' => 'Katarzyna Klient', 'phone' => '+48 600 100 200'])->assertRedirect(route('shop.profile.edit'));
        $this->put(route('shop.profile.update'), ['name' => 'K', 'phone' => 'zadzwoń'])->assertSessionHasErrors('phone');

        $this->customer->refresh();
        $this->assertSame(['Katarzyna Klient', '+48 600 100 200'], [$this->customer->name, $this->customer->phone]);
        $this->get(route('shop.profile.edit'))->assertOk()->assertSee('klient@example.com');
    }

    public function test_the_address_book_keeps_one_default_per_role(): void
    {
        $this->post(route('shop.addresses.store'), $this->address('Dom'))->assertRedirect(route('shop.addresses.index'));
        $this->post(route('shop.addresses.store'), $this->address('Biuro', ['company_name' => 'Firma sp. z o.o.', 'tax_id' => 'PL 526-000-12-46', 'is_billing_default' => '1']))
            ->assertSessionHasNoErrors();
        [$home, $office] = CustomerAddress::query()->orderBy('id')->get()->all();

        $this->assertSame([true, false], [$home->is_shipping_default, $home->is_billing_default]);
        $this->assertSame([false, true], [$office->is_shipping_default, $office->is_billing_default]);
        $this->assertSame('5260001246', $office->tax_id);

        $this->delete(route('shop.addresses.destroy', ['address' => $home->token]))->assertRedirect(route('shop.addresses.index'));
        $office->refresh();
        $this->assertSame([true, true], [$office->is_shipping_default, $office->is_billing_default]);
        $this->get(route('shop.dashboard'))->assertOk()->assertSee('Firma sp. z o.o.')->assertSee('5260001246');
        $this->get(route('shop.addresses.index'))->assertOk()->assertSee('Biuro')->assertDontSee('Dom</span>', false);
    }

    public function test_addresses_validate_tax_id_postal_code_and_country(): void
    {
        $this->post(route('shop.addresses.store'), $this->address('Firma', ['company_name' => 'Firma', 'tax_id' => '5260001247']))->assertSessionHasErrors('tax_id');
        $this->post(route('shop.addresses.store'), $this->address('Firma', ['company_name' => 'Firma']))->assertSessionHasErrors('tax_id');
        $this->post(route('shop.addresses.store'), $this->address('Dom', ['postal_code' => '00000']))->assertSessionHasErrors('postal_code');
        $this->post(route('shop.addresses.store'), $this->address('Dom', ['country' => 'brak']))->assertSessionHasErrors('country');
        $this->post(route('shop.addresses.store'), $this->address('Berlin', ['country' => $this->germany->token, 'postal_code' => '10115', 'company_name' => 'GmbH', 'tax_id' => 'DE123456789']))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, CustomerAddress::query()->count());
    }

    public function test_another_customers_address_is_not_found(): void
    {
        $other = $this->zoneAccount('inny@example.com', 'Inny');
        $foreign = (new CustomerAddress())->forceFill(['shop_account_id' => $other->id, 'name' => 'Obcy', 'street' => 'Obca 1', 'postal_code' => '00-001', 'city' => 'Warszawa', 'country_id' => $this->poland->id]);
        $foreign->save();

        $this->put(route('shop.addresses.update', ['address' => $foreign->token]), $this->address('Moje'))->assertNotFound();
        $this->delete(route('shop.addresses.destroy', ['address' => $foreign->token]))->assertNotFound();
    }

    public function test_the_security_screen_uses_the_shop_layout(): void
    {
        $this->get(route('shop.account.security'))->assertOk()->assertViewIs('shop::account.security')
            ->assertSee(text('shop::account.nav.addresses'))
            ->assertSee(route('shop.account.pin.code'), false)
            ->assertDontSee('/vendor/polygon/build/', false);
    }

    public function test_tax_id_checksum(): void
    {
        $this->assertTrue(TaxId::isValid('526-000-12-46'));
        $this->assertTrue(TaxId::isValid('PL5260001246'));
        $this->assertFalse(TaxId::isValid('5260001247'));
        $this->assertFalse(TaxId::isValid('12345'));
    }

    /**
     * @param array<string, string> $overrides
     * @return array<string, string>
     */
    private function address(string $name, array $overrides = []): array
    {
        return [...['name' => $name, 'street' => 'Prosta 1', 'postal_code' => '00-001', 'city' => 'Warszawa', 'country' => $this->poland->token], ...$overrides];
    }
}
