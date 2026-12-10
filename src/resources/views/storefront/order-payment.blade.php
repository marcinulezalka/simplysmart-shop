{{-- Stan płatności zamówienia (podziękowanie, karta zamówienia w koncie): opłacone, anulowane, do zapłaty online (przycisk
do operatora z terminem) albo płatność uzgadniana ze sklepem (bez płatności online). $order (Models\Order), $payUrl
(?string — podpisany adres płatności, gdy zamówienie można opłacić). --}}
@if ($order->isPaid())
    <p class="m-0 flex items-center gap-2 text-sm font-bold text-brand-700"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Success" />{{ text('shop::payments.status_paid', ['date' => local_date($order->paid_at)]) }}</p>
@elseif ($order->cash_on_delivery && $order->status !== \Simplysmart\Shop\Enums\OrderStatus::Cancelled)
    <p class="m-0 text-sm font-semibold text-ink-900">{{ text('shop::orders.cash_on_delivery_total', ['total' => \Simplysmart\Shop\Support\Money::display($order->total)]) }}</p>
@elseif ($order->status === \Simplysmart\Shop\Enums\OrderStatus::Cancelled)
    <p class="m-0 text-sm font-semibold text-accent-600">{{ text('shop::payments.status_cancelled') }}</p>
@elseif ($payUrl !== null)
    <div class="flex flex-wrap items-center gap-3">
        <x-shop::button :href="$payUrl" :icon="\Simplysmart\Shop\Enums\Icon::Payment">{{ text('shop::payments.pay', ['total' => \Simplysmart\Shop\Support\Money::display($order->total)]) }}</x-shop::button>
        @if ($order->payment_due_at !== null)
            <span class="text-sm text-ink-500">{{ text('shop::payments.due', ['date' => local_date($order->payment_due_at, 'L LT')]) }}</span>
        @endif
    </div>
@elseif ($order->payment_due_at === null)
    <p class="m-0 text-sm text-ink-500">{{ text('shop::checkout.payment_later') }}</p>
@else
    <p class="m-0 text-sm text-ink-500">{{ text('shop::payments.status_pending') }}</p>
@endif
