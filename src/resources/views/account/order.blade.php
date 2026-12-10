{{-- Karta zamówienia klienta (Http\Controllers\Account\OrderController::show): stan, data i szczegóły zamówienia.
stan płatności z przyciskiem płatności (etap 7). $order (Models\Order z `items`), $payUrl (?string), $invoiceUrl, $correctionUrl (?string — PDF faktury i korekty, etap 9). --}}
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
    @include('shop::storefront.order-details', ['order' => $order])
@endsection
