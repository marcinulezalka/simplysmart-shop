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

namespace Simplysmart\Shop\Payments;

use Illuminate\Http\Request;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\Payment;

/**
 * Operator płatności: utworzenie transakcji z adresem strony płatności, odczyt i weryfikacja powiadomienia o płatności
 * oraz zwrot. Implementacja: Payments\Tpay\TpayGateway.
 */
interface PaymentGateway
{
    /** Nazwa operatora w `shop_payments.provider`. */
    public function name(): string;

    /**
     * @throws PaymentFailed gdy operator nie utworzył transakcji
     */
    public function create(Payment $payment, Order $order, PaymentUrls $urls): GatewayTransaction;

    /**
     * @throws InvalidNotification gdy powiadomienie nie pochodzi od operatora albo jest niepełne
     */
    public function notification(Request $request): PaymentNotification;

    /**
     * Zwrot $amount groszy płatności.
     *
     * @throws PaymentFailed gdy operator odmówił zwrotu
     */
    public function refund(Payment $payment, int $amount): void;

    /** Odpowiedź, której operator oczekuje po przyjęciu powiadomienia. */
    public function acknowledgement(): string;
}
