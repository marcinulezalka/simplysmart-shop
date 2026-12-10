{{-- Potwierdzenie zamówienia strefy `shop` (Mail\OrderPlacedMail): numer, pozycje, kwoty, adres dostawy i dane do
faktury, przycisk płatności online (etap 7 — podpisany adres do terminu płatności, gdy zamówienie można opłacić); klient
z kontem dostaje odnośnik do zamówienia w panelu. $order (Models\Order). --}}
@extends('shop::mail.layout')

@php($money = \Simplysmart\Shop\Support\Money::class)
@php($cell = 'padding:8px 0;border-bottom:1px solid #e5e7eb;font-size:14px;')
@php($payUrl = \Illuminate\Support\Facades\Route::has(\Simplysmart\Shop\Http\Controllers\Storefront\PaymentController::PAY) && app(\Simplysmart\Shop\Payments\OrderPayments::class)->payable($order) ? \Simplysmart\Shop\Http\Controllers\Storefront\PaymentController::url(app('url'), $order) : null)

@section('content')
    <p style="margin:0 0 16px;">{{ text_email('shop::order_placed.greeting', ['name' => $order->name]) }}</p>
    <p style="margin:0 0 20px;">{{ text_email('shop::order_placed.lead', ['number' => $order->number]) }}</p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;border-collapse:collapse;">
        @foreach ($order->items as $item)
            <tr>
                <td style="{{ $cell }}">{{ $item->quantity }} × {{ $item->product_name }}@if ($item->variant_name !== null) ({{ $item->variant_name }})@endif<br><span style="color:#6b7280;font-size:12px;">{{ $item->sku }}</span></td>
                <td style="{{ $cell }}text-align:right;white-space:nowrap;font-family:'Roboto Mono',ui-monospace,monospace;">{{ $money::display($item->total) }}</td>
            </tr>
        @endforeach
        <tr><td style="padding:8px 0 0;font-size:14px;">{{ text_email('shop::order_placed.subtotal') }}</td><td style="padding:8px 0 0;text-align:right;font-size:14px;">{{ $money::display($order->subtotal) }}</td></tr>
        @if ($order->discount_total > 0)
            <tr><td style="padding:4px 0 0;font-size:14px;color:#047857;">{{ text_email('shop::order_placed.discount', ['code' => (string) $order->discount_code]) }}</td><td style="padding:4px 0 0;text-align:right;font-size:14px;color:#047857;">−{{ $money::display($order->discount_total) }}</td></tr>
        @endif
        @if ($order->shipping_method_name !== null)
            <tr><td style="padding:4px 0 0;font-size:14px;">{{ $order->shipping_method_name }}@if ($order->shipping_point !== null) ({{ $order->shipping_point }})@endif @if ($order->cash_on_delivery) · {{ text_email('shop::order_placed.cash_on_delivery') }}@endif</td><td style="padding:4px 0 0;text-align:right;font-size:14px;">{{ $money::display($order->shipping_total) }}</td></tr>
        @endif
        <tr><td style="padding:8px 0 0;font-size:16px;font-weight:700;">{{ text_email('shop::order_placed.total') }}</td><td style="padding:8px 0 0;text-align:right;font-size:16px;font-weight:700;">{{ $money::display($order->total) }}</td></tr>
    </table>
    @foreach (['shipping' => $order->shippingAddress(), 'billing' => $order->billingAddress()] as $role => $address)
        <p style="margin:0 0 4px;font-weight:700;">{{ text_email('shop::order_placed.' . $role) }}</p>
        <p style="margin:0 0 16px;font-size:14px;">
            {{ $address->name }}<br>
            @if ($address->companyName !== null){{ $address->companyName }}, {{ $address->taxId }}<br>@endif
            {{ $address->street }}<br>{{ $address->postalCode }} {{ $address->city }}, {{ $address->countryName }}
        </p>
    @endforeach
    @if ($payUrl !== null)
        <p style="margin:0 0 12px;font-size:14px;">{{ text_email('shop::order_placed.pay_until', ['date' => local_date($order->payment_due_at ?? $order->placed_at, 'L LT')]) }}</p>
        <p style="margin:0 0 20px;"><a href="{{ $payUrl }}" style="display:inline-block;padding:12px 20px;border-radius:999px;background:#059669;color:#ffffff;font-weight:700;text-decoration:none;">{{ text_email('shop::order_placed.pay') }}</a></p>
    @elseif ($order->cash_on_delivery)
        <p style="margin:0 0 20px;font-size:14px;">{{ text_email('shop::order_placed.cod_info') }}</p>
    @elseif ($order->payment_due_at === null)
        <p style="margin:0 0 20px;font-size:14px;">{{ text_email('shop::order_placed.payment_later') }}</p>
    @endif
    @if ($order->shop_account_id !== null)
        <a href="{{ route('shop.orders.show', ['order' => $order->token]) }}" style="display:inline-block;padding:12px 20px;border-radius:999px;background:#059669;color:#ffffff;font-weight:700;text-decoration:none;">{{ text_email('shop::order_placed.open') }}</a>
    @endif
@endsection
