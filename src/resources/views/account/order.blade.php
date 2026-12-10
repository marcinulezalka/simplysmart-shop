{{-- Karta zamówienia klienta (Http\Controllers\Account\OrderController::show): stan, data i szczegóły zamówienia.
stan płatności z przyciskiem płatności (etap 7). $order (Models\Order z `items`), $payUrl (?string). --}}
@extends('shop::layouts.account')

@section('title', text('shop::orders.number', ['number' => $order->number]))
@section('lead', text('shop::orders.placed', ['date' => local_date($order->placed_at), 'status' => $order->status->label()]))

@section('account')
    <p class="m-0"><a class="text-sm font-bold text-brand-600" href="{{ route(\Simplysmart\Shop\Http\Controllers\Account\OrderController::INDEX) }}">{{ text('shop::orders.back') }}</a></p>
    @include('shop::storefront.order-payment', ['order' => $order, 'payUrl' => $payUrl])
    @include('shop::storefront.order-details', ['order' => $order])
@endsection
