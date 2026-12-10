{{-- Karta zamówienia w panelu (Http\Controllers\Admin\OrderController::show): stan, kontakt, pozycje z kwotami, adresy
i uwagi, płatności u operatora (etap 7); z `orders.manage` zmiana stanu (dalej według OrderStatus::next()) i anulowanie,
które oddaje towar do magazynów i zwraca płatność; dostawa i przesyłki (etap 8): nadanie u przewoźnika metody, odświeżenie i etykieta PDF.
$order (Models\Order z `items`, `payments`, `shipments`, `invoice`), $canManage, $canShip, $method (?Models\ShippingMethod),
$canInvoice, $correction (?Invoice polygonu) — faktura (etap 9). --}}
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
        @if ($order->isPaid())
            <span class="pg-badge pg-badge--info">{{ text('shop::admin.orders.paid', ['date' => local_date($order->paid_at)]) }}</span>
        @elseif ($order->payment_due_at !== null && $order->status !== \Simplysmart\Shop\Enums\OrderStatus::Cancelled)
            <span class="pg-badge">{{ text('shop::admin.orders.unpaid', ['date' => local_date($order->payment_due_at, 'L LT')]) }}</span>
        @endif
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
    <h2 class="pg-panel__heading">{{ text('shop::admin.invoices.section') }}</h2>
    @if ($order->invoice !== null)
        <p>
            <span class="pg-badge pg-badge--info">{{ $order->invoice->name }}</span> <span class="pg-badge">{{ $order->invoice->status->label() }}</span>
            @if ($order->invoice->status === \Simplysmart\Polygon\Enums\InvoiceStatus::Sent)
                <a class="pg-button pg-button--text" href="{{ route('shop_admin.orders.invoice', ['order' => $order->token]) }}"><x-polygon::icon name="download" />{{ text('shop::admin.invoices.pdf') }}</a>
            @endif
            @if ($correction !== null)
                · {{ text('shop::admin.invoices.correction') }} <span class="pg-badge">{{ $correction->name }}</span> <span class="pg-badge">{{ $correction->status->label() }}</span>
                @if ($correction->status === \Simplysmart\Polygon\Enums\InvoiceStatus::Sent)
                    <a class="pg-button pg-button--text" href="{{ route('shop_admin.orders.invoice', ['order' => $order->token, 'korekta' => 1]) }}"><x-polygon::icon name="download" />{{ text('shop::admin.invoices.pdf') }}</a>
                @endif
            @endif
        </p>
    @else
        <p class="pg-panel__muted">{{ $order->invoice_requested ? text('shop::admin.invoices.requested') : text('shop::admin.invoices.none') }}@if ($order->invoice_error !== null) — <span class="pg-panel__danger">{{ $order->invoice_error }}</span>@endif</p>
        @if ($canManage && $canInvoice)
            <form method="POST" action="{{ route('shop_admin.orders.invoice.store', ['order' => $order->token]) }}">
                @csrf
                <button class="pg-button pg-button--tonal" type="submit"><x-polygon::icon name="invoice" />{{ text('shop::admin.invoices.issue') }}</button>
            </form>
        @endif
        @error('invoice')
            <p class="pg-panel__danger">{{ $message }}</p>
        @enderror
    @endif

    @if ($order->shipping_method_name !== null)
        <h2 class="pg-panel__heading">{{ text('shop::admin.shipping.section') }}</h2>
        <p>
            {{ $order->shipping_method_name }}@if ($order->shipping_carrier !== null) <span class="pg-badge">{{ $order->shipping_carrier->label() }}</span>@endif
            @if ($order->shipping_point !== null) · {{ text('shop::checkout.point') }} <code>{{ $order->shipping_point }}</code>@endif
            @if ($order->cash_on_delivery) <span class="pg-badge pg-badge--info">{{ text('shop::admin.shipping.cod', ['total' => $money::display($order->total)]) }}</span>@endif
            · {{ text('shop::admin.shipping.weight', ['weight' => local_number($order->weight / 1000, 2)]) }}
        </p>
        @if ($order->shipments->isNotEmpty())
            <ul class="pg-panel__entries">
                @foreach ($order->shipments->sortBy('id') as $shipment)
                    <li class="pg-panel__entry pg-card pg-card--outlined">
                        <div class="pg-panel__entry-head">
                            <div class="pg-panel__entry-text">
                                <h3 class="pg-panel__entry-name pg-title-medium">{{ $shipment->carrier->label() }} <code>{{ $shipment->tracking_number ?? text('shop::admin.shipping.tracking_pending') }}</code></h3>
                                <p class="pg-panel__entry-meta"><span class="pg-badge">{{ $shipment->status->label() }}</span>@if ($shipment->tracking_url !== null) <a href="{{ $shipment->tracking_url }}" rel="noopener" target="_blank">{{ text('shop::admin.shipping.track') }}</a>@endif</p>
                            </div>
                        </div>
                        @if ($canManage)
                            <div class="pg-panel__entry-actions">
                                <a class="pg-button pg-button--tonal" href="{{ route('shop_admin.shipments.label', ['shipment' => $shipment->token]) }}"><x-polygon::icon name="download" />{{ text('shop::admin.shipping.label') }}</a>
                                <form method="POST" action="{{ route('shop_admin.shipments.refresh', ['shipment' => $shipment->token]) }}">
                                    @csrf
                                    <button class="pg-button pg-button--text" type="submit"><x-polygon::icon name="redo" />{{ text('shop::admin.shipping.refresh') }}</button>
                                </form>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
        @if ($canManage && $canShip)
            <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('shop_admin.orders.shipments.store', ['order' => $order->token]) }}">
                @csrf
                <h3 class="pg-card__title">{{ text('shop::admin.shipping.ship') }}</h3>
                <div class="pg-panel__fields pg-panel__fields--row">
                    @foreach (['weight' => max(1, $order->weight), 'length' => $method?->parcel_length ?? 30, 'width' => $method?->parcel_width ?? 20, 'height' => $method?->parcel_height ?? 10] as $field => $default)
                        <div @class(['pg-text-field', 'pg-text-field--invalid' => $errors->has($field)])>
                            <input class="pg-text-field__input" id="ship-{{ $field }}" name="{{ $field }}" type="number" min="1" value="{{ old($field, $default) }}" required placeholder=" ">
                            <label class="pg-text-field__label" for="ship-{{ $field }}">{{ text('shop::admin.shipping.parcel_' . $field) }}</label>
                        </div>
                    @endforeach
                    @if ($order->shipping_carrier === \Simplysmart\Shop\Enums\ShippingCarrier::InpostLocker)
                        <div class="pg-text-field">
                            <select class="pg-text-field__input" id="ship-template" name="template">
                                @foreach (\Simplysmart\Shop\Models\ShippingMethod::PARCEL_TEMPLATES as $template)
                                    <option value="{{ $template }}" @selected(old('template', $method?->parcel_template) === $template)>{{ text('shop::admin.shipping.templates.' . $template) }}</option>
                                @endforeach
                            </select>
                            <label class="pg-text-field__label" for="ship-template">{{ text('shop::admin.shipping.parcel_template') }}</label>
                        </div>
                    @endif
                    <div class="pg-text-field">
                        <input class="pg-text-field__input" id="ship-insurance" name="insurance" value="{{ old('insurance') }}" inputmode="decimal" placeholder=" ">
                        <label class="pg-text-field__label" for="ship-insurance">{{ text('shop::admin.shipping.parcel_insurance') }}</label>
                    </div>
                </div>
                @if ($order->shipments->contains(fn ($shipment) => $shipment->status !== \Simplysmart\Shop\Enums\ShipmentStatus::Cancelled))
                    <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="additional" value="1">{{ text('shop::admin.shipping.additional') }}</label>
                @endif
                @error('shipment')
                    <p class="pg-panel__danger">{{ $message }}</p>
                @enderror
                <p><button class="pg-button" type="submit"><x-polygon::icon name="publish" />{{ text('shop::admin.shipping.ship_action') }}</button></p>
            </form>
        @endif
    @endif
    @if ($order->payments->isNotEmpty())
        @php($paymentLabel = fn (string $field) => text_data('shop::' . \Simplysmart\Shop\Models\Payment::class, $field))
        <h2 class="pg-panel__heading">{{ text('shop::admin.orders.payments') }}</h2>
        <div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('shop::admin.orders.payments') }}">
            <table class="pg-table">
                <thead>
                    <tr>
                        <th scope="col">{{ $paymentLabel('created_at') }}</th>
                        <th scope="col">{{ $paymentLabel('provider') }}</th>
                        <th scope="col">{{ $paymentLabel('title') }}</th>
                        <th scope="col">{{ $paymentLabel('status') }}</th>
                        <th scope="col" class="pg-table__number">{{ $paymentLabel('amount') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->payments->sortBy('id') as $payment)
                        <tr>
                            <th scope="row">{{ $payment->created_at === null ? '' : local_date($payment->created_at, 'L LT') }}</th>
                            <td>{{ $payment->provider }}</td>
                            <td><code>{{ $payment->title ?? $payment->external_id ?? '—' }}</code></td>
                            <td><span @class(['pg-badge', 'pg-badge--info' => $payment->status === \Simplysmart\Shop\Enums\PaymentStatus::Paid])>{{ $payment->status->label() }}</span></td>
                            <td class="pg-table__number">{{ $money::display($payment->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    @if ($order->notes !== null)
        <h2 class="pg-panel__heading">{{ $label('notes') }}</h2>
        <p>{!! nl2br(e($order->notes)) !!}</p>
    @endif
    @if ($order->cancelled_at !== null)
        <p class="pg-panel__muted">{{ $label('cancelled_at') }}: {{ local_date($order->cancelled_at) }}</p>
    @endif
@endsection
