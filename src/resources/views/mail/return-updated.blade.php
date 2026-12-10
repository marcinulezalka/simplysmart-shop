{{-- Zwrot zgłoszony albo zmieniony (Mail\ReturnUpdatedMail): numer, stan i kolejny krok, kwota zwrotu, notatka sklepu.
$order (Models\Order), $orderReturn (Models\OrderReturn). --}}
@extends('shop::mail.layout')

@section('content')
    <p style="margin:0 0 16px;">{{ text_email('shop::return_updated.greeting', ['name' => $order->name]) }}</p>
    <p style="margin:0 0 12px;">{{ text_email('shop::return_updated.status', ['number' => $orderReturn->name, 'status' => $orderReturn->status->label()]) }}</p>
    <p style="margin:0 0 16px;">{{ text_email('shop::return_updated.next.' . $orderReturn->status->value, ['amount' => \Simplysmart\Shop\Support\Money::display($orderReturn->refund_amount)]) }}</p>
    @if ($orderReturn->decision_note !== null && $orderReturn->decision_note !== '')
        <p style="margin:0;font-size:14px;color:#6b7280;">{{ $orderReturn->decision_note }}</p>
    @endif
@endsection
