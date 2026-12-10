{{-- Zamówienia klienta (Http\Controllers\Account\OrderController::index): numer, data, stan, liczba pozycji i kwota
z odnośnikiem do karty zamówienia. $orders (LengthAwarePaginator<Models\Order> z `items_count`). --}}
@extends('shop::layouts.account')

@section('title', text('shop::account.nav.orders'))
@section('lead', text('shop::orders.lead'))

@section('account')
    @include('shop::account.order-list', ['orders' => $orders])
    <x-shop::pagination :paginator="$orders" />
@endsection
