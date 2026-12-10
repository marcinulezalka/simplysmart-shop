{{-- Anulowanie nieopłaconego zamówienia po terminie płatności (Mail\OrderCancelledMail). $order (Models\Order). --}}
@extends('shop::mail.layout')

@section('content')
    <p style="margin:0 0 16px;">{{ text_email('shop::order_cancelled.greeting', ['name' => $order->name]) }}</p>
    <p style="margin:0 0 16px;">{{ text_email('shop::order_cancelled.lead', ['number' => $order->number]) }}</p>
    <p style="margin:0;font-size:14px;color:#6b7280;">{{ text_email('shop::order_cancelled.again') }}</p>
@endsection
