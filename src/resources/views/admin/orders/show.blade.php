{{-- Karta zamówienia w panelu (Http\Controllers\Admin\OrderController::show): stan, kontakt, pozycje z kwotami, adresy
i uwagi; z `orders.manage` zmiana stanu (dalej według OrderStatus::next()) i anulowanie, które oddaje towar do
magazynów. $order (Models\Order z `items`), $canManage. --}}
@extends('shop::admin.layouts.panel')

@php($money = \Simplysmart\Shop\Support\Money::class)
@php($label = fn (string $field) => text_data('shop::' . \Simplysmart\Shop\Models\Order::class, $field))
@php($itemLabel = fn (string $field) => text_data('shop::' . \Simplysmart\Shop\Models\OrderItem::class, $field))

@section('title', $order->number)

@section('content')
    <p><a class="pg-button pg-button--text" href="{{ route('shop_admin.orders.index') }}">{{ text('shop::admin.orders.back') }}</a></p>
    <p class="pg-panel__lead pg-body-large">
        <span @class(['pg-badge', 'pg-badge--info' => $order->status !== \Simplysmart\Shop\Enums\OrderStatus::Cancelled])>{{ $order->status->label() }}</span>
        {{ local_date($order->placed_at) }} · {{ $order->name }} · {{ $order->email }}@if ($order->phone !== null) · {{ $order->phone }}@endif
        @if ($order->shop_account_id === null) <span class="pg-badge">{{ text('shop::admin.orders.guest') }}</span>@endif
    </p>

    @if ($canManage && ($order->status->next() !== [] || $order->status->isCancellable()))
        <div class="pg-panel__section pg-panel__button-row">
            @foreach ($order->status->next() as $next)
                <form method="POST" action="{{ route('shop_admin.orders.status.update', ['order' => $order->token]) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="status" value="{{ $next->value }}">
                    <button class="pg-button pg-button--tonal" type="submit"><x-polygon::icon name="check" />{{ text('shop::admin.orders.mark', ['status' => $next->label()]) }}</button>
                </form>
            @endforeach
            @if ($order->status->isCancellable())
                <form method="POST" action="{{ route('shop_admin.orders.cancel', ['order' => $order->token]) }}">
                    @csrf
                    <button class="pg-button pg-button--text pg-panel__danger" type="submit"><x-polygon::icon name="block" />{{ text('shop::admin.orders.cancel') }}</button>
                </form>
            @endif
        </div>
    @endif

    <h2 class="pg-panel__heading">{{ text('shop::admin.orders.items') }}</h2>
    <div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('shop::admin.orders.items') }}">
        <table class="pg-table">
            <thead>
                <tr>
                    <th scope="col">{{ $itemLabel('sku') }}</th>
                    <th scope="col">{{ $itemLabel('product_name') }}</th>
                    <th scope="col" class="pg-table__number">{{ $itemLabel('unit_price') }}</th>
                    <th scope="col" class="pg-table__number">{{ $itemLabel('tax_rate') }}</th>
                    <th scope="col" class="pg-table__number">{{ $itemLabel('quantity') }}</th>
                    <th scope="col" class="pg-table__number">{{ $itemLabel('total') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <th scope="row"><code>{{ $item->sku }}</code></th>
                        <td>{{ $item->product_name }}@if ($item->variant_name !== null) <span class="pg-panel__muted">· {{ $item->variant_name }}</span>@endif</td>
                        <td class="pg-table__number">{{ $money::display($item->unit_price) }}</td>
                        <td class="pg-table__number">{{ $item->tax_rate === null ? text('shop::admin.orders.tax_exempt') : local_number((float) $item->tax_rate) . '%' }}</td>
                        <td class="pg-table__number">{{ local_number($item->quantity) }}</td>
                        <td class="pg-table__number">{{ $money::display($item->total) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><th scope="row" colspan="5">{{ $label('subtotal') }}</th><td class="pg-table__number">{{ $money::display($order->subtotal) }}</td></tr>
                @if ($order->discount_total > 0 || $order->discount_code !== null)
                    <tr><th scope="row" colspan="5">{{ $label('discount_total') }}@if ($order->discount_code !== null) <code>{{ $order->discount_code }}</code>@endif @if ($order->free_shipping)<span class="pg-badge">{{ $label('free_shipping') }}</span>@endif</th><td class="pg-table__number">−{{ $money::display($order->discount_total) }}</td></tr>
                @endif
                <tr><th scope="row" colspan="5">{{ $label('shipping_total') }}</th><td class="pg-table__number">{{ $money::display($order->shipping_total) }}</td></tr>
                <tr><th scope="row" colspan="5"><strong>{{ $label('total') }}</strong></th><td class="pg-table__number"><strong>{{ $money::display($order->total) }}</strong></td></tr>
            </tfoot>
        </table>
    </div>

    <div class="pg-panel__section pg-panel__fields pg-panel__fields--row">
        @foreach (['shipping_address' => $order->shippingAddress(), 'billing_address' => $order->billingAddress()] as $field => $address)
            <section class="pg-card pg-card--outlined">
                <h2 class="pg-card__title">{{ $label($field) }}</h2>
                <p>{{ $address->name }}<br>@if ($address->companyName !== null){{ $address->companyName }} · {{ text('shop::account.addresses.tax_id_short') }} {{ $address->taxId }}<br>@endif{{ $address->street }}<br>{{ $address->postalCode }} {{ $address->city }}, {{ $address->countryName }}@if ($address->phone !== null)<br>{{ $address->phone }}@endif</p>
            </section>
        @endforeach
    </div>
    @if ($order->notes !== null)
        <h2 class="pg-panel__heading">{{ $label('notes') }}</h2>
        <p>{!! nl2br(e($order->notes)) !!}</p>
    @endif
    @if ($order->cancelled_at !== null)
        <p class="pg-panel__muted">{{ $label('cancelled_at') }}: {{ local_date($order->cancelled_at) }}</p>
    @endif
@endsection
