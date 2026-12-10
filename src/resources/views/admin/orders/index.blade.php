{{-- Sekcja „Zamówienia” (Http\Controllers\Admin\OrderController::index): zamówienia organizacji (najnowsze pierwsze)
z filtrem stanu i wyszukiwaniem po numerze, e-mailu i kupującym; numer, data, kupujący, stan, pozycje i kwota.
$orders (LengthAwarePaginator<Models\Order> z `items_count`), $status (?Enums\OrderStatus), $statuses, $search. --}}
@extends('shop::admin.layouts.panel')

@php($money = \Simplysmart\Shop\Support\Money::class)

@section('title', text('shop::admin.sections.orders.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('shop::admin.orders.lead') }}</p>

    <form class="pg-panel__section pg-panel__fields pg-panel__fields--row" method="GET" action="{{ route('shop_admin.orders.index') }}" role="search">
        <div class="pg-text-field">
            <input class="pg-text-field__input" id="orders-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder=" ">
            <label class="pg-text-field__label" for="orders-search">{{ text('shop::admin.orders.search') }}</label>
        </div>
        <div class="pg-text-field">
            <select class="pg-text-field__input" id="orders-status" name="status">
                <option value="">{{ text('shop::admin.orders.all_statuses') }}</option>
                @foreach ($statuses as $option)
                    <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                @endforeach
            </select>
            <label class="pg-text-field__label" for="orders-status">{{ text_data('shop::' . \Simplysmart\Shop\Models\Order::class, 'status') }}</label>
        </div>
        <p><button class="pg-button pg-button--tonal" type="submit"><x-polygon::icon name="search" />{{ text('shop::admin.products.search_action') }}</button></p>
    </form>

    <h2 class="pg-panel__heading">{{ text('shop::admin.orders.count', ['count' => local_number($orders->total())]) }}</h2>
    @if ($orders->isEmpty())
        <p class="pg-panel__muted">{{ text('shop::admin.orders.empty') }}</p>
    @else
        <div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('shop::admin.sections.orders.label') }}">
            <table class="pg-table">
                <thead>
                    <tr>
                        <th scope="col">{{ text_data('shop::' . \Simplysmart\Shop\Models\Order::class, 'number') }}</th>
                        <th scope="col">{{ text_data('shop::' . \Simplysmart\Shop\Models\Order::class, 'placed_at') }}</th>
                        <th scope="col">{{ text_data('shop::' . \Simplysmart\Shop\Models\Order::class, 'name') }}</th>
                        <th scope="col">{{ text_data('shop::' . \Simplysmart\Shop\Models\Order::class, 'status') }}</th>
                        <th scope="col" class="pg-table__number">{{ text('shop::admin.orders.items') }}</th>
                        <th scope="col" class="pg-table__number">{{ text_data('shop::' . \Simplysmart\Shop\Models\Order::class, 'total') }}</th>
                        <th scope="col"><span class="pg-visually-hidden">{{ text('shop::admin.orders.open') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <th scope="row"><code>{{ $order->number }}</code></th>
                            <td>{{ local_date($order->placed_at) }}</td>
                            <td>{{ $order->name }}<br><span class="pg-panel__muted pg-body-small">{{ $order->email }}</span>@if ($order->shop_account_id === null) <span class="pg-badge">{{ text('shop::admin.orders.guest') }}</span>@endif</td>
                            <td><span @class(['pg-badge', 'pg-badge--info' => $order->status !== \Simplysmart\Shop\Enums\OrderStatus::Cancelled])>{{ $order->status->label() }}</span>@if ($order->isPaid()) <span class="pg-badge">{{ text('shop::admin.orders.paid_short') }}</span>@endif</td>
                            <td class="pg-table__number">{{ local_number($order->items_count ?? 0) }}</td>
                            <td class="pg-table__number">{{ $money::display($order->total) }}</td>
                            <td class="pg-panel__actions-cell">
                                <a class="pg-button pg-button--text" href="{{ route('shop_admin.orders.show', ['order' => $order->token]) }}">{{ text('shop::admin.orders.open') }}<span class="pg-visually-hidden">: {{ $order->number }}</span><x-polygon::icon name="chevron-right" /></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($orders->hasPages())
            <nav class="pg-panel__section pg-panel__button-row" aria-label="{{ text('shop::admin.products.pages') }}">
                @if ($orders->previousPageUrl() !== null)
                    <a class="pg-button pg-button--text" href="{{ $orders->previousPageUrl() }}" rel="prev">{{ text('shop::admin.products.previous') }}</a>
                @endif
                <span class="pg-panel__muted">{{ text('shop::admin.products.page', ['page' => local_number($orders->currentPage()), 'pages' => local_number($orders->lastPage())]) }}</span>
                @if ($orders->nextPageUrl() !== null)
                    <a class="pg-button pg-button--text" href="{{ $orders->nextPageUrl() }}" rel="next">{{ text('shop::admin.products.next') }}<x-polygon::icon name="chevron-right" /></a>
                @endif
            </nav>
        @endif
    @endif
@endsection
