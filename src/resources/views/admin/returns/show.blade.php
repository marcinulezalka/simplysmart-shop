{{-- Karta zwrotu w panelu (Http\Controllers\Admin\ReturnController::show): zamówienie, stan, powód i uwagi klienta,
konto do zwrotu, pozycje z kwotami, a z `orders.manage` — kolejny krok (przyjęcie albo odrzucenie z notatką, przyjęcie
towaru, zwrot pieniędzy). $orderReturn (Models\OrderReturn z `order`, `items.orderItem`), $canManage. --}}
@extends('shop::admin.layouts.panel')

@php($money = \Simplysmart\Shop\Support\Money::class)
@php($status = \Simplysmart\Shop\Enums\ReturnStatus::class)

@section('title', $orderReturn->name)

@section('content')
    <p><a class="pg-button pg-button--text" href="{{ route('shop_admin.returns.index') }}">{{ text('shop::admin.returns.back') }}</a>
        @if ($orderReturn->order !== null)<a class="pg-button pg-button--text" href="{{ route('shop_admin.orders.show', ['order' => $orderReturn->order->token]) }}">{{ text('shop::admin.returns.order', ['number' => $orderReturn->order->number]) }}</a>@endif</p>
    <p class="pg-panel__lead pg-body-large"><span class="pg-badge pg-badge--info">{{ $orderReturn->status->label() }}</span> {{ local_date($orderReturn->requested_at) }} · {{ $orderReturn->reason->label() }}</p>
    @if ($orderReturn->customer_note !== null)
        <p>{!! nl2br(e($orderReturn->customer_note)) !!}</p>
    @endif
    @if ($orderReturn->bank_account !== null)
        <p>{{ text('shop::returns.bank_account') }}: <code>{{ $orderReturn->bank_account }}</code></p>
    @endif

    <div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('shop::returns.items') }}">
        <table class="pg-table">
            <tbody>
                @foreach ($orderReturn->items as $item)
                    <tr>
                        <th scope="row"><code>{{ $item->orderItem?->sku }}</code> {{ $item->orderItem?->product_name }}</th>
                        <td class="pg-table__number">{{ local_number($item->quantity) }}</td>
                        <td class="pg-table__number">{{ $money::display($item->refund) }}</td>
                    </tr>
                @endforeach
                @if ($orderReturn->shipping_refund > 0)
                    <tr><th scope="row">{{ text('shop::admin.returns.shipping') }}</th><td></td><td class="pg-table__number">{{ $money::display($orderReturn->shipping_refund) }}</td></tr>
                @endif
            </tbody>
            <tfoot>
                <tr><th scope="row" colspan="2"><strong>{{ text_data('shop::' . \Simplysmart\Shop\Models\OrderReturn::class, 'refund_amount') }}</strong></th><td class="pg-table__number"><strong>{{ $money::display($orderReturn->refund_amount) }}</strong></td></tr>
            </tfoot>
        </table>
    </div>
    @if ($orderReturn->decision_note !== null)
        <p class="pg-panel__muted">{{ $orderReturn->decision_note }}</p>
    @endif

    @error('action')
        <p class="pg-panel__danger">{{ $message }}</p>
    @enderror
    @if ($canManage)
        @php($actions = match ($orderReturn->status) {
            $status::Requested => ['accept', 'reject'],
            $status::Accepted => ['receive', 'reject'],
            $status::Received => ['refund'],
            default => [],
        })
        <div class="pg-panel__section pg-panel__button-row">
            @foreach ($actions as $action)
                <form method="POST" action="{{ route('shop_admin.returns.update', ['return' => $orderReturn->token]) }}" class="pg-panel__fields">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="action" value="{{ $action }}">
                    @if ($action === 'reject')
                        <div class="pg-text-field">
                            <input class="pg-text-field__input" id="return-note" name="decision_note" maxlength="1000" placeholder=" ">
                            <label class="pg-text-field__label" for="return-note">{{ text_data('shop::' . \Simplysmart\Shop\Models\OrderReturn::class, 'decision_note') }}</label>
                        </div>
                    @endif
                    <button @class(['pg-button', 'pg-button--text pg-panel__danger' => $action === 'reject']) type="submit">{{ text('shop::admin.returns.actions.' . $action, ['amount' => $money::display($orderReturn->refund_amount)]) }}</button>
                </form>
            @endforeach
        </div>
        @if ($orderReturn->status === $status::Received && $orderReturn->order?->cash_on_delivery)
            <p class="pg-panel__muted">{{ text('shop::admin.returns.cod_hint') }}</p>
        @endif
    @endif
@endsection
