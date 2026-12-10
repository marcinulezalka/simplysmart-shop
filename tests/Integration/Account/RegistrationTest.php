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

use Illuminate\Support\Facades\Mail;
use Simplysmart\Polygon\Mail\LoginCodeMail;
use Simplysmart\Shop\Models\ShopAccount;

/**
 * Rejestracja klienta: nowe konto z akceptacją regulaminu i kodem z e-maila, ten sam następny krok dla zajętego adresu
 * (bez zmiany konta), wymagana zgoda, pełna ścieżka do PIN-u i pulpitu oraz logowanie zawsze kodem i PIN-em (strefa bez
 * zaufanych urządzeń) z mailem w wyglądzie sklepu.
 */
class RegistrationTest extends AccountTestCase
{
    public function test_a_new_customer_registers_confirms_the_code_sets_a_pin_and_lands_on_the_dashboard(): void
    {
        Mail::fake();
        $this->get(route('shop.register'))->assertOk()->assertViewIs('shop::auth.register')->assertSee(route('shop.register.store'), false);

        $response = $this->post(route('shop.register.store'), ['name' => 'Kasia Klient', 'email' => 'Kasia@Example.com', 'terms' => '1']);

        $account = ShopAccount::query()->sole();
        $this->assertSame('Kasia Klient', $account->name);
        $this->assertSame('kasia@example.com', $account->emailAddress());
        $this->assertNotNull($account->terms_accepted_at);
        $response->assertRedirect(route('shop.auth.code'));
        $code = '';
        Mail::assertSent(LoginCodeMail::class, function (LoginCodeMail $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });

        $this->post(route('shop.auth.code.store'), ['code' => $code])->assertRedirect(route('shop.auth.pin-setup'));
        $this->followRedirects($this->post(route('shop.auth.pin-setup.store'), ['pin' => self::PIN, 'pin_confirmation' => self::PIN]))
            ->assertOk()->assertSee('Witaj, Kasia Klient');
    }

    public function test_a_taken_address_gets_the_same_next_step_without_changing_the_account(): void
    {
        $this->zoneAccount('jan@example.com', 'Jan Stały');
        Mail::fake();

        $this->post(route('shop.register.store'), ['name' => 'Ktoś Inny', 'email' => 'jan@example.com', 'terms' => '1'])
            ->assertRedirect(route('shop.auth.code'));

        $this->assertSame(['Jan Stały'], ShopAccount::query()->pluck('name')->all());
        Mail::assertSent(LoginCodeMail::class);
    }

    public function test_the_terms_must_be_accepted(): void
    {
        $this->post(route('shop.register.store'), ['name' => 'Kasia', 'email' => 'kasia@example.com'])->assertSessionHasErrors('terms');

        $this->assertSame(0, ShopAccount::query()->count());
    }

    public function test_every_sign_in_asks_for_the_email_code_and_the_mail_uses_the_shop_layout(): void
    {
        $this->assertFalse($this->zone()->auth()->trustedDevicesEnabled);
        $account = $this->zoneAccount('ola@example.com', 'Ola');
        Mail::fake();
        $this->post(route('shop.auth.login.store'), ['email' => 'ola@example.com']);

        Mail::assertSent(LoginCodeMail::class, function (LoginCodeMail $mail): bool {
            $html = $mail->render();

            return str_contains($html, '#059669') && str_contains($html, $mail->code);
        });
        $this->get(route('shop.auth.login'))->assertSee(route('shop.register'), false);
        $this->assertNull($account->refresh()->terms_accepted_at);
    }
}
