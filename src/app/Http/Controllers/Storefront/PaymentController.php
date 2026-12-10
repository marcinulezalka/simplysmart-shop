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

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Redirector;
use Psr\Log\LoggerInterface;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Payments\InvalidNotification;
use Simplysmart\Shop\Payments\OrderPayments;
use Simplysmart\Shop\Payments\PaymentFailed;
use Simplysmart\Shop\Payments\PaymentGateway;
use Simplysmart\Shop\Payments\PaymentUrls;
use Simplysmart\Shop\Queries\OrderList;
use Simplysmart\Shop\Storefront\StorefrontContext;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Płatności na witrynie (etap 7): rozpoczęcie płatności zamówienia (podpisany adres do terminu płatności — z podziękowania,
 * e-maila i konta; przekierowanie na stronę operatora) i powiadomienie operatora (serwer–serwer, poza sesją i CSRF:
 * zweryfikowane — zapisane i potwierdzone, inne — 400 bez szczegółów, z wpisem w logu).
 */
final readonly class PaymentController
{
    public const string PAY = 'shop.storefront.payment';

    public const string NOTIFY = 'shop.storefront.payment.notify';

    public function __construct(
        private OrderPayments $payments,
        private Redirector $redirect,
    ) {}

    /**
     * Podpisany adres płatności zamówienia, ważny do terminu płatności.
     */
    public static function url(UrlGenerator $urls, Order $order): string
    {
        return $urls->temporarySignedRoute(self::PAY, $order->payment_due_at ?? CarbonImmutable::now(), ['order' => $order->token]);
    }

    public function pay(StorefrontContext $context, OrderList $orders, UrlGenerator $urls, string $order): RedirectResponse
    {
        $record = $orders->find($context->organization(), $order) ?? throw new NotFoundHttpException();
        $thanks = $urls->temporarySignedRoute(CheckoutController::THANKS, CarbonImmutable::now()->addDays(CheckoutController::THANKS_LINK_DAYS), ['order' => $record->token]);
        if (! $this->payments->payable($record)) {
            return $this->redirect->to($thanks);
        }
        try {
            $url = $this->payments->start($record, new PaymentUrls($thanks, $thanks, $urls->route(self::NOTIFY)));
        } catch (PaymentFailed) {
            return $this->redirect->to($thanks)->withErrors(['payment' => text('shop::payments.failed')]);
        }

        return $url === null ? $this->redirect->to($thanks)->with(StatusMessage::KEY, text('shop::payments.paid')) : $this->redirect->away($url);
    }

    public function notify(Request $request, PaymentGateway $gateway, LoggerInterface $log): Response
    {
        try {
            $this->payments->record($gateway->notification($request));
        } catch (InvalidNotification $exception) {
            $log->warning('Odrzucone powiadomienie o płatności: ' . $exception->getMessage(), ['ip' => $request->ip()]);

            return new Response('FALSE', 400, ['Content-Type' => 'text/plain']);
        }

        return new Response($gateway->acknowledgement(), 200, ['Content-Type' => 'text/plain']);
    }
}
