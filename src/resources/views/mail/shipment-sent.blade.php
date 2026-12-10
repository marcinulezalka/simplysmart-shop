{{-- Zamówienie nadane (Mail\ShipmentSentMail): numer przesyłki, przewoźnik i odnośnik do śledzenia. $order
(Models\Order), $shipment (Models\Shipment). --}}
@extends('shop::mail.layout')

@section('content')
    <p style="margin:0 0 16px;">{{ text_email('shop::shipment_sent.greeting', ['name' => $order->name]) }}</p>
    <p style="margin:0 0 16px;">{{ text_email('shop::shipment_sent.lead', ['number' => $order->number, 'method' => (string) $order->shipping_method_name]) }}</p>
    <p style="margin:0 0 20px;padding:16px;border-radius:16px;background:#ecfdf5;font-family:'Roboto Mono',ui-monospace,monospace;font-size:20px;font-weight:700;color:#059669;text-align:center;">{{ $shipment->tracking_number }}</p>
    @if ($shipment->tracking_url !== null)
        <a href="{{ $shipment->tracking_url }}" style="display:inline-block;padding:12px 20px;border-radius:999px;background:#059669;color:#ffffff;font-weight:700;text-decoration:none;">{{ text_email('shop::shipment_sent.track') }}</a>
    @endif
@endsection
