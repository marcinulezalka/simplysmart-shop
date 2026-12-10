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

namespace Simplysmart\Shop\Http\Controllers\Storefront;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Simplysmart\Polygon\Enums\InvoiceStatus;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Shop\Cart\CartSummaries;
use Simplysmart\Shop\Cart\CurrentCart;
use Simplysmart\Shop\Cart\ShoppingCart;
use Simplysmart\Shop\Customers\AddressBook;
use Simplysmart\Shop\Customers\CountryOptions;
use Simplysmart\Shop\Customers\LegalLinks;
use Simplysmart\Shop\Http\Requests\Storefront\CheckoutRequest;
use Simplysmart\Shop\Models\Cart;
use Simplysmart\Shop\Models\CustomerAddress;
use Simplysmart\Shop\Models\NewsletterSubscriber;
use Simplysmart\Shop\Newsletter\Subscriptions;
use Simplysmart\Shop\Orders\CartChanged;
use Simplysmart\Shop\Orders\PlaceOrder;
use Simplysmart\Shop\Orders\ShippingUnavailable;
use Simplysmart\Shop\Payments\OrderPayments;
use Simplysmart\Shop\Payments\PaymentSettings;
use Simplysmart\Shop\Queries\OrderList;
use Simplysmart\Shop\Shipping\ShippingQuotes;
use Simplysmart\Shop\Shipping\ShippingSettings;
use Simplysmart\Shop\Storefront\StorefrontContext;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Zamówienie na witrynie (`routes/root.php`): formularz (gość podaje e-mail, zalogowany klient zamawia na e-mail konta
 * z adresami domyślnymi z książki adresów; metody dostawy z cenami dla kraju dostawy, pobranie i punkt odbioru na mapie
 * InPost — etap 8), złożenie (Orders\PlaceOrder; zmieniony koszyk wraca do koszyka z
 * komunikatem; przy płatnościach online — dalej na stronę operatora, etap 7) i podziękowanie z numerem i stanem płatności —
w sesji, w której zamówienie złożono, albo pod podpisanym adresem (powrót od operatora, e-mail).
 */
final readonly class CheckoutController
{
    public const string SHOW = 'shop.storefront.checkout';

    public const string STORE = 'shop.storefront.checkout.store';

    public const string THANKS = 'shop.storefront.checkout.thanks';

    /** Ważność podpisanego adresu podziękowania (powrót od operatora płatności, e-mail) w dniach. */
    public const int THANKS_LINK_DAYS = 30;

    /** Token ostatniego zamówienia złożonego w tej sesji (strona podziękowania). */
    public const string PLACED_SESSION_KEY = 'shop.order.placed';

    public function __construct(
        private StorefrontContext $context,
        private CurrentCart $current,
        private ShoppingCart $carts,
        private CartSummaries $summaries,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function show(Request $request, AddressBook $addresses, CountryOptions $countries, LegalLinks $legal, PaymentSettings $payments, ShippingQuotes $quotes, ShippingSettings $shipping): View|RedirectResponse
    {
        $cart = $this->current->find($request);
        if ($cart instanceof Cart && $this->carts->refresh($cart) > 0) {
            return $this->redirect->route(CartController::SHOW)->withErrors(['cart' => text('shop::cart.changed')]);
        }
        $summary = $this->summaries->for($cart);
        if ($summary->isEmpty()) {
            return $this->redirect->route(CartController::SHOW);
        }
        $customer = $this->current->customer();
        $book = $customer === null ? null : $addresses->all($customer);
        $shippingAddress = $book?->first(static fn(CustomerAddress $address): bool => $address->is_shipping_default);
        $oldCountry = $request->old('shipping.country');
        $country = is_string($oldCountry) ? $countries->find($oldCountry) : null;
        $country ??= $shippingAddress->country ?? $countries->default();
        $organization = $this->context->organization();

        return $this->views->make('shop::storefront.checkout', [
            'summary' => $summary,
            'customer' => $customer,
            'shipping' => $shippingAddress,
            'billing' => $book?->first(static fn(CustomerAddress $address): bool => $address->is_billing_default),
            'countries' => $countries->all(),
            'defaultCountry' => $countries->default(),
            'termsUrl' => $legal->terms(),
            'privacyUrl' => $legal->privacy(),
            'onlinePayment' => $payments->enabled(),
            'hasShipping' => $quotes->hasMethods($organization),
            'shippingOptions' => $quotes->options($organization, $country?->id, $summary->weight(), $summary->subtotal(), $summary->freeShipping()),
            'shippingCountry' => $country,
            'geowidgetToken' => $shipping->geowidgetToken(),
            'geowidgetSandbox' => $shipping->flag('inpost.sandbox'),
        ]);
    }

    public function store(CheckoutRequest $request, PlaceOrder $orders, OrderPayments $payments, UrlGenerator $urls, Subscriptions $newsletter): RedirectResponse
    {
        $cart = $this->current->find($request) ?? throw new NotFoundHttpException();
        try {
            $order = $orders->handle($cart, $request->toCheckoutData(), $this->current->customer());
        } catch (CartChanged) {
            return $this->redirect->route(CartController::SHOW)->withErrors(['cart' => text('shop::cart.changed')]);
        } catch (ShippingUnavailable) {
            return $this->redirect->route(self::SHOW)->withInput()->withErrors([CheckoutRequest::SHIPPING_METHOD => text('shop::checkout.shipping_unavailable')]);
        }
        $this->current->forget($request);
        $request->session()->put(self::PLACED_SESSION_KEY, $order->token);
        if ($request->boolean(CheckoutRequest::NEWSLETTER)) {
            $newsletter->subscribe($this->context->organization(), $order->email, $order->locale, NewsletterSubscriber::SOURCE_CHECKOUT, text('shop::newsletter.consent'), $request->ip(), $this->current->customer());
        }
        if ($payments->payable($order)) {
            return $this->redirect->to(PaymentController::url($urls, $order));
        }

        return $this->redirect->route(self::THANKS, ['order' => $order->token])->with(StatusMessage::KEY, text('shop::checkout.placed', ['number' => $order->number]));
    }

    public function thanks(Request $request, OrderList $orders, OrderPayments $payments, UrlGenerator $urls, string $order): View
    {
        if ($request->session()->get(self::PLACED_SESSION_KEY) !== $order && ! $request->hasValidSignature()) {
            throw new NotFoundHttpException();
        }
        $record = $orders->find($this->context->organization(), $order) ?? throw new NotFoundHttpException();

        return $this->views->make('shop::storefront.thanks', [
            'order' => $record,
            'customer' => $this->current->customer(),
            'payUrl' => $payments->payable($record) ? PaymentController::url($urls, $record) : null,
            'invoiceUrl' => $record->invoice?->status === InvoiceStatus::Sent ? $urls->temporarySignedRoute(InvoiceController::DOWNLOAD, CarbonImmutable::now()->addDays(self::THANKS_LINK_DAYS), ['order' => $record->token]) : null,
        ]);
    }
}
