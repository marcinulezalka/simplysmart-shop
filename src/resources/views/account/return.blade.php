{{-- Zwrot z panelu klienta (Http\Controllers\Account\ReturnController::create): formularz zwrotu zamówienia.
$order, $returnable, $reasons, $deadline, $action. --}}
@extends('shop::layouts.account')

@section('title', text('shop::returns.title', ['number' => $order->number]))
@section('lead', text('shop::returns.lead'))

@section('account')
    @include('shop::returns.form')
@endsection
