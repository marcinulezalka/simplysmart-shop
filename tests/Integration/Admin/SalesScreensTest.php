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

namespace Simplysmart\Shop\Tests\Integration\Admin;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Simplysmart\Polygon\Invoicing\SaveInvoicingAccount;
use Simplysmart\Polygon\Models\Dictionaries\TaxRate;
use Simplysmart\Polygon\Models\Invoice;
use Simplysmart\Polygon\Tests\Fixtures\Fakturownia\FakturowniaStubs;
use Simplysmart\Shop\Enums\DiscountType;
use Illuminate\Support\Facades\Mail;
use Simplysmart\Shop\Enums\CampaignStatus;
use Simplysmart\Shop\Enums\OrderStatus;
use Simplysmart\Shop\Mail\NewsletterMail;
use Simplysmart\Shop\Models\NewsletterCampaign;
use Simplysmart\Shop\Enums\ReturnReason;
use Simplysmart\Shop\Enums\ReturnStatus;
use Simplysmart\Shop\Returns\OrderReturns;
use Simplysmart\Shop\Returns\ReturnData;
use Simplysmart\Shop\Enums\StockMovementType;
use Simplysmart\Shop\Inventory\StockMovements;
use Simplysmart\Shop\Inventory\Warehouses;
use Simplysmart\Shop\Models\DiscountCode;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\OrderItem;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Models\StockLevel;
use Simplysmart\Shop\Models\StockMovement;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Orders\OrderStock;

/**
 * Sekcje sprzedaży panelu: zamówienia (lista, karta, zmiana stanu, anulowanie oddające towar — raz), kody rabatowe
 * z `promotions.manage` oraz bufor bezpieczeństwa wariantu w formularzu i na ekranie stanów.
 */
class SalesScreensTest extends AdminTestCase
{
    private Variant $variant;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        $rate = (new TaxRate())->forceFill(['name' => '23%', 'type' => 'standard', 'rate' => 23, 'valid_from' => '2011-01-01']);
        $rate->save();
        $product = (new Product())->forceFill(['name' => 'Kurtka', 'organization_id' => $this->organization->id, 'tax_rate_id' => $rate->id]);
        $product->save();
        $this->variant = (new Variant())->forceFill(['name' => 'M', 'sku' => 'KUR-M', 'product_id' => $product->id, 'organization_id' => $this->organization->id]);
        $this->variant->save();
        $this->app->make(StockMovements::class)->record($this->app->make(Warehouses::class)->default($this->organization), $this->variant, StockMovementType::Receipt, 10);

        $address = ['name' => 'Jan Kowalski', 'street' => 'Prosta 1', 'postal_code' => '00-001', 'city' => 'Warszawa', 'country_code' => 'PL', 'country_name' => 'Polska'];
        $this->order = (new Order())->forceFill([
            'organization_id' => $this->organization->id, 'number' => '2026/000001', 'name' => 'Jan Kowalski', 'email' => 'jan@example.com',
            'subtotal' => 60000, 'total' => 60000, 'shipping_address' => $address, 'billing_address' => $address, 'locale' => 'pl', 'placed_at' => now(),
        ]);
        $this->order->save();
        (new OrderItem())->forceFill(['order_id' => $this->order->id, 'variant_id' => $this->variant->id, 'product_name' => 'Kurtka', 'sku' => 'KUR-M', 'unit_price' => 20000, 'quantity' => 3, 'total' => 60000])->save();
        $this->app->make(OrderStock::class)->sell($this->organization, $this->variant, 3, $this->order->number);
    }

    public function test_sales_moves_an_order_on_and_cancelling_returns_the_stock_once(): void
    {
        $this->signInWithRole('sales');
        $show = route('shop_admin.orders.show', ['order' => $this->order->token]);

        $this->get(route('shop_admin.orders.index', ['q' => 'jan@']))->assertOk()->assertSee('2026/000001');
        $this->get($show)->assertOk()->assertSee('KUR-M')->assertSee('Anuluj zamówienie');
        $this->put(route('shop_admin.orders.status.update', ['order' => $this->order->token]), ['status' => 'processing'])->assertRedirect($show);
        $this->put(route('shop_admin.orders.status.update', ['order' => $this->order->token]), ['status' => 'placed'])->assertSessionHasErrors('status');

        $this->post(route('shop_admin.orders.cancel', ['order' => $this->order->token]))->assertRedirect($show);
        $this->post(route('shop_admin.orders.cancel', ['order' => $this->order->token]))->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::Cancelled, $this->order->refresh()->status);
        $this->assertNotNull($this->order->cancelled_at);
        $this->assertSame(10, StockLevel::query()->where('variant_id', $this->variant->id)->sole()->quantity);
        $this->assertSame(3, StockMovement::query()->where('type', StockMovementType::Cancellation->value)->sole()->quantity);
    }

    public function test_sales_issues_an_invoice_from_the_order_card(): void
    {
        Http::fake(['*account.json*' => FakturowniaStubs::response('account.ok')]);
        $this->organization->forceFill(['nip' => '5261040828', 'street' => 'ul. Prosta 2', 'postal_code' => '90-001', 'city' => 'Łódź', 'country_code' => 'PL'])->save();
        $this->app->make(SaveInvoicingAccount::class)->save($this->organization, 'sklep', 'secret-api-token', null);
        $this->signInWithRole('sales');
        Queue::fake();

        $this->get(route('shop_admin.orders.show', ['order' => $this->order->token]))->assertOk()->assertSee('Wystaw fakturę');
        $this->post(route('shop_admin.orders.invoice.store', ['order' => $this->order->token]))->assertSessionHasNoErrors();
        $this->post(route('shop_admin.orders.invoice.store', ['order' => $this->order->token]))->assertSessionHasErrors('invoice');

        $invoice = Invoice::query()->sole();
        $this->assertSame([$invoice->id, '600.00'], [$this->order->refresh()->invoice_id, $invoice->total_gross]);
    }

    public function test_sales_moves_a_return_and_support_only_reads_it(): void
    {
        $this->order->forceFill(['paid_at' => now()])->save();
        $return = $this->app->make(OrderReturns::class)->create($this->order, new ReturnData([$this->order->items()->firstOrFail()->id => 1], ReturnReason::Damaged, 'Pęknięty zamek', null));
        $this->signInWithRole('sales');
        $show = route('shop_admin.returns.show', ['return' => $return->token]);

        $this->get(route('shop_admin.returns.index'))->assertOk()->assertSee($return->name);
        $this->get($show)->assertOk()->assertSee('Pęknięty zamek')->assertSee('Przyjmij zwrot');
        $this->put(route('shop_admin.returns.update', ['return' => $return->token]), ['action' => 'accept'])->assertRedirect($show);
        $this->put(route('shop_admin.returns.update', ['return' => $return->token]), ['action' => 'refund'])->assertSessionHasErrors('action');
        $this->assertSame(ReturnStatus::Accepted, $return->refresh()->status);

        $this->post(route($this->zone()->routeName('auth.logout')));
        $this->signInWithRole('support', email: 'pomoc@example.com');
        $this->get(route('shop_admin.returns.show', ['return' => $return->token]))->assertOk()->assertDontSee('Towar dotarł</button>', false);
        $this->put(route('shop_admin.returns.update', ['return' => $return->token]), ['action' => 'receive'])->assertForbidden();
    }

    public function test_content_drafts_tests_and_sends_a_campaign(): void
    {
        Mail::fake();
        $this->signInWithRole('content');
        $this->post(route('shop_admin.newsletter.campaigns.store'), ['name' => 'Nowości', 'body' => 'Nowa kolekcja **już jest**.'])->assertSessionHasNoErrors();
        $campaign = NewsletterCampaign::query()->sole();
        $edit = route('shop_admin.newsletter.campaigns.edit', ['campaign' => $campaign->token]);

        $this->post(route('shop_admin.newsletter.campaigns.test', ['campaign' => $campaign->token]), ['email' => 'test@example.com'])->assertRedirect($edit);
        Mail::assertQueued(NewsletterMail::class, static fn(NewsletterMail $mail): bool => $mail->hasTo('test@example.com') && $mail->unsubscribeUrl === null);
        $this->post(route('shop_admin.newsletter.campaigns.send', ['campaign' => $campaign->token]))->assertRedirect($edit);
        $this->post(route('shop_admin.newsletter.campaigns.send', ['campaign' => $campaign->token]))->assertSessionHasErrors('campaign');
        $this->assertSame(CampaignStatus::Sent, $campaign->refresh()->status);
        $this->get(route('shop_admin.newsletter.subscribers.export'))->assertOk()->assertHeader('Content-Type', 'text/csv; charset=utf-8');
    }

    public function test_support_reads_orders_but_cannot_change_them_and_content_has_no_access(): void
    {
        $this->signInWithRole('support', email: 'pomoc@example.com');
        $this->get(route('shop_admin.orders.show', ['order' => $this->order->token]))->assertOk()->assertDontSee('Anuluj zamówienie');
        $this->post(route('shop_admin.orders.cancel', ['order' => $this->order->token]))->assertForbidden();
        $this->post(route($this->zone()->routeName('auth.logout')));
        $this->signInWithRole('content', email: 'redakcja@example.com');
        $this->get(route('shop_admin.orders.index'))->assertForbidden();
    }

    public function test_content_manages_discount_codes_and_sales_cannot(): void
    {
        $this->signInWithRole('content');
        $index = route('shop_admin.promotions.codes.index');

        $this->post(route('shop_admin.promotions.codes.store'), ['name' => 'Lato', 'code' => 'lato-10', 'type' => 'percent', 'amount' => '10', 'min_order_value' => '199,99', 'starts_at' => '2026-06-01T00:00', 'ends_at' => '2026-08-31T23:59', 'is_active' => '1'])
            ->assertRedirect($index);
        $this->post(route('shop_admin.promotions.codes.store'), ['name' => 'Zły', 'code' => 'LATO-10', 'type' => 'percent', 'amount' => '120', 'starts_at' => '2026-06-02T00:00', 'ends_at' => '2026-06-01T00:00'])
            ->assertSessionHasErrors(['code', 'amount', 'ends_at']);
        $this->post(route('shop_admin.promotions.codes.store'), ['name' => 'Dostawa', 'code' => 'DOSTAWA', 'type' => 'free_shipping'])->assertSessionHasNoErrors();

        $code = DiscountCode::query()->where('code', 'LATO-10')->sole();
        $this->assertSame([DiscountType::Percent, 10, 19999, true], [$code->type, $code->value, $code->min_order_value, $code->is_active]);
        $this->put(route('shop_admin.promotions.codes.update', ['code' => $code->token]), ['name' => 'Lato', 'code' => 'LATO-10', 'type' => 'amount', 'amount' => '25,50'])->assertRedirect($index);
        $this->assertSame([DiscountType::Amount, 2550, false], [$code->refresh()->type, $code->value, $code->is_active]);
        $this->get($index)->assertOk()->assertSee('LATO-10')->assertSee('Darmowa dostawa');

        $this->delete(route('shop_admin.promotions.codes.destroy', ['code' => $code->token]))->assertRedirect($index);
        $this->assertSame(['DOSTAWA'], DiscountCode::query()->pluck('code')->all());

        $this->post(route($this->zone()->routeName('auth.logout')));
        $this->signInWithRole('sales', email: 'sprzedaz@example.com');
        $this->get(route('shop_admin.promotions.codes.index'))->assertForbidden();
    }

    public function test_the_variant_safety_buffer_is_saved_and_shown_with_stock(): void
    {
        $this->signInWithRole('content');
        $this->put(route('shop_admin.catalog.products.variants.update', ['variant' => $this->variant->token]), ['sku' => 'KUR-M', 'price' => '200', 'safety_stock' => '4', 'is_active' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertSame(4, $this->variant->refresh()->safety_stock);

        $this->post(route($this->zone()->routeName('auth.logout')));
        $this->signInWithRole('warehouse', email: 'magazyn@example.com');
        $this->get(route('shop_admin.inventory.stock.show', ['variant' => $this->variant->token]))->assertOk()->assertSee('Bufor bezpieczeństwa')->assertSee('Sprzedaż');
    }
}
