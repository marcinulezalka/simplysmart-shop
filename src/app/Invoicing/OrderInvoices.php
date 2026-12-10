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

namespace Simplysmart\Shop\Invoicing;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Psr\Log\LoggerInterface;
use Simplysmart\Polygon\Contractors\ContractorData;
use Simplysmart\Polygon\Contractors\ContractorRejected;
use Simplysmart\Polygon\Contractors\SaveContractor;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Enums\InvoiceStatus;
use Simplysmart\Polygon\Enums\PaymentMethod;
use Simplysmart\Polygon\Identifiers\Nip;
use Simplysmart\Polygon\Integrations\Fakturownia\FakturowniaFailed;
use Simplysmart\Polygon\Invoicing\InvoiceData;
use Simplysmart\Polygon\Invoicing\InvoicePdf;
use Simplysmart\Polygon\Invoicing\InvoicingAccounts;
use Simplysmart\Polygon\Invoicing\InvoicingRejected;
use Simplysmart\Polygon\Invoicing\IssueInvoice;
use Simplysmart\Polygon\Models\Contractor;
use Simplysmart\Polygon\Models\Invoice;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Enums\OrderStatus;
use Simplysmart\Shop\Mail\OrderInvoiceMail;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Providers\ShopServiceProvider;

/**
 * Faktury zamówień przez polygon (Invoicing\IssueInvoice → Fakturownia): nabywca z adresu do faktury jako kontrahent
 * organizacji sklepu (firma — po NIP-ie, osoba — po e-mailu i nazwie; numer VAT spoza Polski w uwagach), pozycje od
 * brutto (Invoicing\InvoiceLines — suma równa zapłaconej kwocie), korekta do zera przy anulowaniu, PDF z Fakturowni
 * i wysyłka faktury oraz korekty klientowi e-mailem z PDF-em, gdy Fakturownia nada numer (deliver(), komenda
 * `shop:invoices:deliver`). Organizacja bez konta Fakturowni nie wystawia faktur; błąd wystawienia trafia do
 * `invoice_error` zamówienia i do logu.
 */
final readonly class OrderInvoices
{
    public function __construct(
        private IssueInvoice $issue,
        private SaveContractor $contractors,
        private InvoicingAccounts $accounts,
        private InvoicePdf $pdf,
        private Mailer $mailer,
        private LoggerInterface $log,
        private ConnectionInterface $database,
    ) {}

    public function available(Order $order): bool
    {
        $organization = Organization::query()->find($order->organization_id);

        return $organization instanceof Organization && $this->accounts->of($organization) !== null;
    }

    public function canIssue(Order $order): bool
    {
        return $order->invoice_id === null && $order->status !== OrderStatus::Cancelled && $this->available($order);
    }

    /**
     * Wystawia fakturę, jeśli klient o nią prosił i zamówienie ją dostaje (opłacone albo za pobraniem przy realizacji).
     */
    public function issueIfRequested(Order $order): void
    {
        if ($order->invoice_requested && $this->canIssue($order)) {
            $this->issue($order);
        }
    }

    /**
     * Wystawia fakturę pod blokadą zamówienia: równoległe żądanie (podwójne kliknięcie, powiadomienie z panelem) dostaje
     * fakturę wystawioną przez pierwsze, bez drugiej.
     *
     * @return Invoice|null null — błąd wystawienia (w `invoice_error`)
     */
    public function issue(Order $order): ?Invoice
    {
        return $this->database->transaction(function () use ($order): ?Invoice {
            $query = Order::query();
            $query->whereKey($order->id)->lockForUpdate();
            $locked = $query->firstOrFail();
            if ($locked->invoice_id !== null) {
                $order->setRawAttributes($locked->getAttributes(), true);

                return Invoice::query()->find($locked->invoice_id);
            }

            return $this->issueLocked($order);
        });
    }

    private function issueLocked(Order $order): ?Invoice
    {
        $order->loadMissing('items');
        $organization = Organization::query()->findOrFail($order->organization_id);
        try {
            $invoice = $this->issue->issue($organization, $this->contractor($organization, $order), new InvoiceData(
                CarbonImmutable::today(),
                $order->placed_at->startOfDay(),
                InvoiceLines::for($order),
                CarbonImmutable::today(),
                $order->cash_on_delivery ? PaymentMethod::Cash : PaymentMethod::Transfer,
                notes: text('shop::invoices.notes', ['number' => $order->number], $order->locale),
            ));
        } catch (InvoicingRejected|ContractorRejected $rejected) {
            $order->forceFill([Order::INVOICE_ERROR => mb_substr($rejected->getMessage(), 0, 255)])->save();
            $this->log->warning("Faktura zamówienia {$order->number} nie została wystawiona: {$rejected->getMessage()}");

            return null;
        }
        $order->forceFill([Order::INVOICE_ID => $invoice->id, Order::INVOICE_ERROR => null])->save();

        return $invoice;
    }

    /**
     * Korekta do zera faktury anulowanego zamówienia (gdy jest faktura bez korekty).
     */
    public function correct(Order $order, string $reason): ?Invoice
    {
        $invoice = $order->invoice_id === null ? null : Invoice::query()->find($order->invoice_id);
        if (! $invoice instanceof Invoice || $invoice->corrections()->exists()) {
            return null;
        }
        try {
            return $this->issue->correct($invoice, $reason);
        } catch (InvoicingRejected $rejected) {
            $order->forceFill([Order::INVOICE_ERROR => mb_substr($rejected->getMessage(), 0, 255)])->save();

            return null;
        }
    }

    public function correction(Order $order): ?Invoice
    {
        if ($order->invoice_id === null) {
            return null;
        }
        $query = Invoice::query();
        $query->where(Invoice::CORRECTED_INVOICE_ID, $order->invoice_id);

        return $query->first();
    }

    /**
     * PDF faktury (albo korekty) wysłanej do Fakturowni; null — jeszcze nie wysłana.
     *
     * @throws FakturowniaFailed
     */
    public function pdf(Order $order, bool $correction = false): ?string
    {
        $invoice = $correction ? $this->correction($order) : ($order->invoice_id === null ? null : Invoice::query()->find($order->invoice_id));

        return $invoice instanceof Invoice && $invoice->status === InvoiceStatus::Sent ? $this->pdf->of($invoice) : null;
    }

    /**
     * Wysyła klientom faktury i korekty, które Fakturownia już przyjęła, a klient ich jeszcze nie dostał.
     *
     * @return int liczba wysłanych maili
     */
    public function deliver(): int
    {
        $sent = 0;
        $query = Order::query();
        $query->whereNotNull(Order::INVOICE_ID)->where(static function (Builder $query): void {
            $query->whereNull(Order::INVOICE_NOTIFIED_AT)->orWhere(static function (Builder $query): void {
                $query->whereNull(Order::CORRECTION_NOTIFIED_AT)->whereExists(static function (QueryBuilder $corrections): void {
                    $corrections->from(Invoice::TABLE)->whereColumn(Invoice::TABLE . '.' . Invoice::CORRECTED_INVOICE_ID, Order::TABLE . '.' . Order::INVOICE_ID);
                });
            });
        });
        foreach ($query->lazyById() as $order) {
            foreach ([[false, Order::INVOICE_NOTIFIED_AT], [true, Order::CORRECTION_NOTIFIED_AT]] as [$correction, $column]) {
                if ($order->getAttribute($column) !== null) {
                    continue;
                }
                try {
                    $pdf = $this->pdf($order, $correction);
                } catch (FakturowniaFailed) {
                    continue;
                }
                if ($pdf === null) {
                    continue;
                }
                $invoice = $correction ? $this->correction($order) : Invoice::query()->find($order->invoice_id);
                $this->mailer->to($order->email)->queue((new OrderInvoiceMail(ShopServiceProvider::ZONE, $order, (string) $invoice?->name, base64_encode($pdf), $correction))->forOrganization($order->organization_id));
                $order->forceFill([$column => CarbonImmutable::now()])->save();
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * @throws ContractorRejected
     */
    private function contractor(Organization $organization, Order $order): Contractor
    {
        $address = $order->billingAddress();
        $polish = $address->countryCode === 'PL';
        $nip = $polish && $address->taxId !== null ? Nip::normalise($address->taxId) : null;
        $data = new ContractorData(
            $address->companyName ?? $address->name,
            nip: $nip,
            street: $address->street,
            postalCode: $address->postalCode,
            city: $address->city,
            countryCode: $address->countryCode,
            email: $order->email,
            phone: $address->phone ?? $order->phone,
            notes: ! $polish && $address->taxId !== null ? text('shop::invoices.vat_number', ['number' => $address->taxId]) : null,
        );
        $query = Contractor::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id);
        if ($nip !== null) {
            $query->where(Contractor::NIP, $nip);
        } else {
            $query->whereNull(Contractor::NIP)->where(Contractor::EMAIL, $order->email)->where(ColumnNames::NAME, $data->name);
        }

        return $this->contractors->save($organization, $data, $query->first());
    }
}
