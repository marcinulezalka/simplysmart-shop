{{-- Karta zamówienia klienta (Http\Controllers\Account\OrderController::show): stan, data i szczegóły zamówienia.
stan płatności z przyciskiem płatności (etap 7). $order (Models\Order z `items`), $payUrl (?string), $invoiceUrl, $correctionUrl (?string — PDF faktury i korekty, etap 9), $returnUrl (?string — formularz zwrotu, etap 10a). --}}
@extends('shop::layouts.account')

@section('title', text('shop::orders.number', ['number' => $order->number]))
@section('lead', text('shop::orders.placed', ['date' => local_date($order->placed_at), 'status' => $order->status->label()]))

@section('account')
    <p class="m-0"><a class="text-sm font-bold text-brand-600" href="{{ route(\Simplysmart\Shop\Http\Controllers\Account\OrderController::INDEX) }}">{{ text('shop::orders.back') }}</a></p>
    @include('shop::storefront.order-payment', ['order' => $order, 'payUrl' => $payUrl])
    @if ($invoiceUrl !== null || $correctionUrl !== null)
        <div class="flex flex-wrap gap-3">
            @if ($invoiceUrl !== null)
                <x-shop::button variant="secondary" size="sm" :href="$invoiceUrl">{{ text('shop::orders.invoice') }}</x-shop::button>
            @endif
            @if ($correctionUrl !== null)
                <x-shop::button variant="secondary" size="sm" :href="$correctionUrl">{{ text('shop::orders.correction') }}</x-shop::button>
            @endif
        </div>
    @elseif ($order->invoice_requested && $order->status !== \Simplysmart\Shop\Enums\OrderStatus::Cancelled)
        <p class="m-0 text-sm text-ink-500">{{ text('shop::orders.invoice_pending') }}</p>
    @endif
    @if ($returnUrl !== null)
        <div><x-shop::button variant="secondary" size="sm" :href="$returnUrl" :icon="\Simplysmart\Shop\Enums\Icon::Returns">{{ text('shop::returns.start') }}</x-shop::button></div>
    @endif
    @if ($order->returns->isNotEmpty())
        <section class="flex flex-col gap-2 rounded-2xl border border-line-200 p-6" aria-labelledby="order-returns">
            <h2 class="m-0 text-base font-extrabold" id="order-returns">{{ text('shop::returns.list') }}</h2>
            @foreach ($order->returns->sortBy('id') as $orderReturn)
                <p class="m-0 flex flex-wrap items-center gap-2 text-sm">
                    <span class="font-mono font-bold">{{ $orderReturn->name }}</span>
                    <x-shop::badge tone="neutral">{{ $orderReturn->status->label() }}</x-shop::badge>
                    <span class="font-mono">{{ \Simplysmart\Shop\Support\Money::display($orderReturn->refund_amount) }}</span>
                </p>
            @endforeach
        </section>
    @endif
    @include('shop::storefront.order-details', ['order' => $order])
@endsection
