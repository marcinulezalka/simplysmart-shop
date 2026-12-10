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

namespace Simplysmart\Shop\Tests\Integration\Storefront;

use Illuminate\Support\Facades\Mail;
use Simplysmart\Polygon\Models\Dictionaries\Country;
use Simplysmart\Shop\Enums\DiscountType;
use Simplysmart\Shop\Enums\OrderStatus;
use Simplysmart\Shop\Enums\StockMovementType;
use Simplysmart\Shop\Http\Controllers\Storefront\CartController;
use Simplysmart\Shop\Http\Controllers\Storefront\CheckoutController;
use Simplysmart\Shop\Mail\OrderPlacedMail;
use Simplysmart\Shop\Models\Cart;
use Simplysmart\Shop\Models\DiscountCode;
use Simplysmart\Shop\Models\NewsletterSubscriber;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\ShopAccount;
use Simplysmart\Shop\Models\StockLevel;
use Simplysmart\Shop\Models\StockMovement;
use Simplysmart\Shop\Models\StockReservation;
use Simplysmart\Shop\Models\Variant;

/**
 * Zamówienie z witryny: gość zamawia na podany e-mail (numer kolejny w roku, kopia pozycji, rabat, ruch sprzedaży,
 * pusty koszyk, potwierdzenie w kolejce), zalogowany klient — na e-mail konta i widzi zamówienie w panelu; zmieniony
 * koszyk wraca do koszyka, a podziękowanie widać tylko w sesji zamówienia.
 */
class CheckoutTest extends StorefrontTestCase
{
    private Country $poland;

    private Variant $variant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->poland = (new Country())->forceFill(['name' => 'Polska', 'alpha_code_2' => 'PL', 'is_default' => true, 'is_active' => true]);
        $this->poland->save();
        config(['polygon.country' => 'PL']);
        $this->variant = $this->product(['pl' => 'Kurtka'], 25000)->variants()->firstOrFail();
        Mail::fake();
    }

    public function test_a_guest_places_an_order_that_takes_stock_and_empties_the_cart(): void
    {
        (new DiscountCode())->forceFill(['name' => 'Lato', 'organization_id' => $this->shop->id, 'code' => 'LATO10', 'type' => DiscountType::Percent, 'value' => 10])->save();
        $this->post(route(CartController::ADD), ['variant' => $this->variant->token, 'quantity' => 2]);
        $this->post(route(CartController::CODE), ['code' => 'LATO10']);
        $this->get(route(CheckoutController::SHOW))->assertOk()->assertSee('Zamawiasz jako gość');

        $response = $this->post(route(CheckoutController::STORE), $this->form(['email' => 'gosc@example.com', 'billing_same' => '0', 'invoice_requested' => '1', 'newsletter' => '1', 'billing' => $this->address('Firma sp. z o.o.', ['company_name' => 'Firma sp. z o.o.', 'tax_id' => '526-000-12-46'])]));

        $order = Order::query()->with('items')->sole();
        $response->assertRedirect(route(CheckoutController::THANKS, ['order' => $order->token]));
        $this->assertSame([now()->year . '/000001', OrderStatus::Placed, 'gosc@example.com', null], [$order->number, $order->status, $order->email, $order->shop_account_id]);
        $this->assertSame([50000, 5000, 45000, 'LATO10'], [$order->subtotal, $order->discount_total, $order->total, $order->discount_code]);
        $this->assertSame(['Jan Kowalski', '5260001246', 'PL', true], [$order->name, $order->billingAddress()->taxId, $order->shippingAddress()->countryCode, $order->invoice_requested]);
        $this->assertSame(['Kurtka', 'KUR-25000', 2, '23.00'], [$order->items[0]->product_name, $order->items[0]->sku, $order->items[0]->quantity, $order->items[0]->tax_rate]);
        $this->assertSame(8, StockLevel::query()->where('variant_id', $this->variant->id)->sole()->quantity);
        $this->assertSame(-2, StockMovement::query()->where('type', StockMovementType::Sale->value)->sole()->quantity);
        $this->assertSame([0, 0], [Cart::query()->count(), StockReservation::query()->count()]);
        Mail::assertQueued(OrderPlacedMail::class, static fn(OrderPlacedMail $mail): bool => $mail->hasTo('gosc@example.com') && $mail->order->is($order));
        $this->assertSame(['gosc@example.com', 'checkout'], [NewsletterSubscriber::query()->sole()->email, NewsletterSubscriber::query()->sole()->source]);

        $this->get(route(CheckoutController::THANKS, ['order' => $order->token]))->assertOk()->assertSee($order->number)->assertSee('Firma sp. z o.o.');
        $this->post(route(CartController::ADD), ['variant' => $this->variant->token, 'quantity' => 1]);
        $this->post(route(CheckoutController::STORE), $this->form(['email' => 'gosc@example.com']));
        $this->assertSame(now()->year . '/000002', Order::query()->latest('id')->firstOrFail()->number);
    }

    public function test_the_checkout_validates_contact_address_and_terms(): void
    {
        $this->post(route(CartController::ADD), ['variant' => $this->variant->token, 'quantity' => 1]);

        $this->post(route(CheckoutController::STORE), $this->form(['email' => 'nie-email', 'terms' => null, 'shipping' => $this->address('Jan', ['postal_code' => '00000'])]))
            ->assertSessionHasErrors(['email', 'terms', 'shipping.postal_code']);
        $this->post(route(CheckoutController::STORE), $this->form(['email' => 'gosc@example.com', 'billing_same' => '0', 'billing' => ['name' => '']]))
            ->assertSessionHasErrors(['billing.name', 'billing.street']);
        $this->assertSame(0, Order::query()->count());
    }

    public function test_a_changed_cart_goes_back_to_the_cart_and_thanks_need_the_session(): void
    {
        $this->post(route(CartController::ADD), ['variant' => $this->variant->token, 'quantity' => 5]);
        $this->variant->forceFill(['safety_stock' => 8])->save();

        $this->post(route(CheckoutController::STORE), $this->form(['email' => 'gosc@example.com']))->assertRedirect(route(CartController::SHOW));
        $this->assertSame([0, 2], [Order::query()->count(), StockReservation::query()->sole()->quantity]);

        $this->post(route(CheckoutController::STORE), $this->form(['email' => 'gosc@example.com']));
        $order = Order::query()->sole();
        $this->get(route(CheckoutController::THANKS, ['order' => $order->token]))->assertOk();
        $other = $order->replicate()->forceFill(['token' => str_repeat('a', 64), 'number' => '1999/000001']);
        $other->save();
        $this->get(route(CheckoutController::THANKS, ['order' => $other->token]))->assertNotFound();
    }

    public function test_a_signed_in_customer_orders_with_the_account_email_and_sees_the_order(): void
    {
        $account = $this->zoneAccount('klient@example.com', 'Kasia Klient');
        $this->assertInstanceOf(ShopAccount::class, $account);
        $this->signInCode($account);
        $this->post(route('shop.auth.pin-setup.store'), ['pin' => self::PIN, 'pin_confirmation' => self::PIN]);
        $this->post(route(CartController::ADD), ['variant' => $this->variant->token, 'quantity' => 1]);
        $this->get(route(CheckoutController::SHOW))->assertOk()->assertSee('klient@example.com');

        $this->post(route(CheckoutController::STORE), $this->form(['email' => 'inny@example.com']))->assertSessionHasNoErrors();

        $order = Order::query()->sole();
        $this->assertSame(['klient@example.com', $account->id], [$order->email, $order->shop_account_id]);
        $this->get(route('shop.orders.index'))->assertOk()->assertSee($order->number);
        $this->get(route('shop.orders.show', ['order' => $order->token]))->assertOk()->assertSee('Kurtka');
        $this->get(route('shop.dashboard'))->assertOk()->assertSee($order->number);
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function form(array $overrides = []): array
    {
        return [
            'phone' => '+48 600 100 200',
            'shipping' => $this->address('Jan Kowalski'),
            'billing_same' => '1',
            'notes' => 'Proszę dzwonić',
            'terms' => '1',
            ...$overrides,
        ];
    }

    /**
     * @param array<string, string> $overrides
     * @return array<string, string>
     */
    private function address(string $name, array $overrides = []): array
    {
        return ['name' => $name, 'street' => 'Prosta 1', 'postal_code' => '00-001', 'city' => 'Warszawa', 'country' => $this->poland->token, ...$overrides];
    }
}
