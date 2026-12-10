{{-- Zamówienie nadane (Mail\ShipmentSentMail): numer przesyłki, przewoźnik i odnośnik do śledzenia. $order
(Models\Order), $shipment (Models\Shipment); odnośnik do zwrotu (konto albo podpisany adres dla gościa, etap 10a). --}}
@extends('shop::mail.layout')

@section('content')
    <p style="margin:0 0 16px;">{{ text_email('shop::shipment_sent.greeting', ['name' => $order->name]) }}</p>
    <p style="margin:0 0 16px;">{{ text_email('shop::shipment_sent.lead', ['number' => $order->number, 'method' => (string) $order->shipping_method_name]) }}</p>
    <p style="margin:0 0 20px;padding:16px;border-radius:16px;background:#ecfdf5;font-family:'Roboto Mono',ui-monospace,monospace;font-size:20px;font-weight:700;color:#059669;text-align:center;">{{ $shipment->tracking_number }}</p>
    @if ($shipment->tracking_url !== null)
        <a href="{{ $shipment->tracking_url }}" style="display:inline-block;padding:12px 20px;border-radius:999px;background:#059669;color:#ffffff;font-weight:700;text-decoration:none;">{{ text_email('shop::shipment_sent.track') }}</a>
    @endif
    @php($returns = app(\Simplysmart\Shop\Returns\OrderReturns::class))
    @php($returnUrl = match (true) {
        ! $returns->canReturn($order) => null,
        $order->shop_account_id !== null => route('shop.orders.returns.create', ['order' => $order->token]),
        \Illuminate\Support\Facades\Route::has(\Simplysmart\Shop\Http\Controllers\Storefront\ReturnController::CREATE) => \Simplysmart\Shop\Http\Controllers\Storefront\ReturnController::url(app('url'), $returns, $order),
        default => null,
    })
    @if ($returnUrl !== null)
        <p style="margin:20px 0 0;font-size:14px;">{{ text_email('shop::shipment_sent.returns', ['date' => local_date($returns->deadline($order))]) }} <a href="{{ $returnUrl }}" style="color:#059669;font-weight:700;">{{ text_email('shop::shipment_sent.return_link') }}</a></p>
    @endif
@endsection
