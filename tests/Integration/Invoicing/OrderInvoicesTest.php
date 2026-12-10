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

namespace Simplysmart\Shop\Tests\Integration\Invoicing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Simplysmart\Polygon\Enums\InvoiceKind;
use Simplysmart\Polygon\Enums\InvoiceStatus;
use Simplysmart\Polygon\Invoicing\InvoiceItemData;
use Simplysmart\Polygon\Invoicing\SaveInvoicingAccount;
use Simplysmart\Polygon\Models\Contractor;
use Simplysmart\Polygon\Models\Invoice;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Polygon\Tests\Fixtures\Fakturownia\FakturowniaStubs;
use Simplysmart\Polygon\Tests\Support\ZonePackageTestCase;
use Simplysmart\Shop\Enums\OrderStatus;
use Simplysmart\Shop\Invoicing\InvoiceLines;
use Simplysmart\Shop\Invoicing\OrderInvoices;
use Simplysmart\Shop\Mail\OrderInvoiceMail;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\OrderItem;
use Simplysmart\Shop\Orders\OrderStatuses;

/**
 * Faktury zamówień: pozycje od brutto z rozłożonym rabatem i dostawą (suma = zapłacona kwota), nabywca firma po NIP-ie
 * i osoba po e-mailu, faktura na prośbę po opłaceniu, korekta przy anulowaniu i wysyłka PDF-a klientowi raz.
 */
class OrderInvoicesTest extends ZonePackageTestCase
{
    use RefreshDatabase;

    private Organization $shop;

    protected function zoneName(): string
    {
        return 'shop';
    }

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        Mail::fake();
        $this->shop = $this->organization('Sklep', ['nip' => '5261040828', 'street' => 'ul. Prosta 2', 'postal_code' => '90-001', 'city' => 'Łódź', 'country_code' => 'PL']);
        Http::fake(['*account.json*' => FakturowniaStubs::response('account.ok')]);
        $this->app->make(SaveInvoicingAccount::class)->save($this->shop, 'sklep', 'secret-api-token', null);
    }

    public function test_lines_spread_the_discount_and_keep_the_paid_total(): void
    {
        $order = $this->order(discount: 1000, shipping: 1500);
        $lines = InvoiceLines::for($order);

        $gross = array_sum(array_map(static fn(InvoiceItemData $line): int => (int) round((float) $line->quantity * (float) $line->unitPriceGross * 100), $lines));
        $this->assertSame($order->total, $gross);
        $this->assertSame(['Kurtka (M)', 'Kurtka (M)', 'Czapka', 'Dostawa: Kurier'], array_map(static fn(InvoiceItemData $line): string => $line->name, $lines));
        $this->assertSame([[2, '330.07'], [1, '330.08'], [1, '23.76'], [1, '15.00']], array_map(static fn(InvoiceItemData $line): array => [(int) $line->quantity, $line->unitPriceGross], $lines));
        $this->assertSame([300, 701], InvoiceLines::allocate(1001, [3000, 7000]));
    }

    public function test_a_requested_invoice_is_issued_from_gross_for_the_company_by_tax_id(): void
    {
        $order = $this->order(company: true);
        $invoices = $this->app->make(OrderInvoices::class);

        $invoices->issueIfRequested($order);
        $again = $invoices->issue(Order::query()->findOrFail($order->id));
        $invoice = Invoice::query()->sole();
        $this->assertSame($invoice->id, $again?->id, 'Drugie wystawienie zwraca istniejącą fakturę.');

        $this->assertSame([$invoice->id, true, '1023.98', InvoiceKind::Vat], [$order->refresh()->invoice_id, $invoice->prices_gross, $invoice->total_gross, $invoice->kind]);
        $this->assertSame(['Firma sp. z o.o.', '5260001246'], [$invoice->buyer_name, $invoice->buyer_nip]);
        $second = $this->order(company: true);
        $invoices->issue($second);
        $this->assertSame(1, Contractor::query()->where('nip', '5260001246')->count(), 'Firma jest jednym kontrahentem.');
    }

    public function test_cancelling_an_invoiced_order_issues_a_correction_and_both_are_mailed_once(): void
    {
        $order = $this->order();
        $invoices = $this->app->make(OrderInvoices::class);
        $invoice = $invoices->issue($order);
        $this->assertInstanceOf(Invoice::class, $invoice);

        $this->app->make(OrderStatuses::class)->cancel($order);
        $correction = Invoice::query()->where('kind', InvoiceKind::Correction->value)->sole();
        $this->assertSame([$invoice->id, '-1023.98', OrderStatus::Cancelled], [$correction->corrected_invoice_id, $correction->total_gross, $order->refresh()->status]);

        $invoice->forceFill(['status' => InvoiceStatus::Sent, 'external_id' => '9001', 'name' => '1/12/2026'])->save();
        $correction->forceFill(['status' => InvoiceStatus::Sent, 'external_id' => '9002', 'name' => 'K1/12/2026'])->save();
        Http::fake(['*invoices/*.pdf*' => Http::response('%PDF-1.4 faktura', 200, ['Content-Type' => 'application/pdf'])]);

        $this->assertSame(2, $invoices->deliver());
        $this->assertSame(0, $invoices->deliver());
        Mail::assertQueued(OrderInvoiceMail::class, static fn(OrderInvoiceMail $mail): bool => ! $mail->correction && $mail->invoiceNumber === '1/12/2026' && $mail->hasTo('jan@example.com'));
        Mail::assertQueued(OrderInvoiceMail::class, static fn(OrderInvoiceMail $mail): bool => $mail->correction && count($mail->attachments()) === 1);
    }

    public function test_an_order_without_a_request_or_an_account_gets_no_invoice(): void
    {
        $order = $this->order(requested: false);
        $invoices = $this->app->make(OrderInvoices::class);
        $invoices->issueIfRequested($order);
        $this->assertSame(0, Invoice::query()->count());

        $other = $this->order();
        $other->forceFill(['organization_id' => $this->organization('Bez konta')->id])->save();
        $this->assertFalse($invoices->canIssue($other));
    }

    private function order(int $discount = 0, int $shipping = 0, bool $company = false, bool $requested = true): Order
    {
        $address = ['name' => 'Jan Kowalski', 'street' => 'Prosta 1', 'postal_code' => '00-001', 'city' => 'Warszawa', 'country_code' => 'PL', 'country_name' => 'Polska'];
        $billing = $company ? [...$address, 'company_name' => 'Firma sp. z o.o.', 'tax_id' => '5260001246'] : $address;
        $subtotal = 3 * 33333 + 2399;
        $order = (new Order())->forceFill([
            'organization_id' => $this->shop->id, 'number' => '2026/00000' . (Order::query()->count() + 1), 'name' => 'Jan Kowalski', 'email' => 'jan@example.com',
            'subtotal' => $subtotal, 'discount_total' => $discount, 'shipping_total' => $shipping, 'total' => $subtotal - $discount + $shipping,
            'shipping_address' => $address, 'billing_address' => $billing, 'locale' => 'pl', 'placed_at' => now(), 'paid_at' => now(),
            'shipping_method_name' => $shipping > 0 ? 'Kurier' : null, 'invoice_requested' => $requested,
        ]);
        $order->save();
        foreach ([['Kurtka', 'M', 33333, 3], ['Czapka', null, 2399, 1]] as [$name, $variant, $price, $quantity]) {
            (new OrderItem())->forceFill(['order_id' => $order->id, 'product_name' => $name, 'variant_name' => $variant, 'sku' => strtoupper($name), 'unit_price' => $price, 'tax_rate' => '23.00', 'quantity' => $quantity, 'total' => $price * $quantity])->save();
        }

        return $order;
    }
}
