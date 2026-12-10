{{-- Sekcja „Zwroty” (Http\Controllers\Admin\ReturnController::index): zwroty organizacji (najnowsze pierwsze) z filtrem
stanu: numer, zamówienie, data, stan i kwota. $returns (LengthAwarePaginator<Models\OrderReturn> z `order`), $status,
$statuses. --}}
@extends('shop::admin.layouts.panel')

@section('title', text('shop::admin.sections.returns.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('shop::admin.returns.lead') }}</p>
    <form class="pg-panel__section pg-panel__fields pg-panel__fields--row" method="GET" action="{{ route('shop_admin.returns.index') }}">
        <div class="pg-text-field">
            <select class="pg-text-field__input" id="returns-status" name="status">
                <option value="">{{ text('shop::admin.orders.all_statuses') }}</option>
                @foreach ($statuses as $option)
                    <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                @endforeach
            </select>
            <label class="pg-text-field__label" for="returns-status">{{ text_data('shop::' . \Simplysmart\Shop\Models\OrderReturn::class, 'status') }}</label>
        </div>
        <p><button class="pg-button pg-button--tonal" type="submit"><x-polygon::icon name="search" />{{ text('shop::admin.products.search_action') }}</button></p>
    </form>
    @if ($returns->isEmpty())
        <p class="pg-panel__muted">{{ text('shop::admin.returns.empty') }}</p>
    @else
        <div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('shop::admin.sections.returns.label') }}">
            <table class="pg-table">
                <thead>
                    <tr>
                        <th scope="col">{{ text_data('shop::' . \Simplysmart\Shop\Models\OrderReturn::class, 'name') }}</th>
                        <th scope="col">{{ text_data('shop::' . \Simplysmart\Shop\Models\OrderReturn::class, 'requested_at') }}</th>
                        <th scope="col">{{ text_data('shop::' . \Simplysmart\Shop\Models\OrderReturn::class, 'status') }}</th>
                        <th scope="col" class="pg-table__number">{{ text_data('shop::' . \Simplysmart\Shop\Models\OrderReturn::class, 'refund_amount') }}</th>
                        <th scope="col"><span class="pg-visually-hidden">{{ text('shop::admin.orders.open') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($returns as $orderReturn)
                        <tr>
                            <th scope="row"><code>{{ $orderReturn->name }}</code><br><span class="pg-panel__muted pg-body-small">{{ $orderReturn->order?->name }}</span></th>
                            <td>{{ local_date($orderReturn->requested_at) }}</td>
                            <td><span class="pg-badge">{{ $orderReturn->status->label() }}</span></td>
                            <td class="pg-table__number">{{ \Simplysmart\Shop\Support\Money::display($orderReturn->refund_amount) }}</td>
                            <td class="pg-panel__actions-cell"><a class="pg-button pg-button--text" href="{{ route('shop_admin.returns.show', ['return' => $orderReturn->token]) }}">{{ text('shop::admin.orders.open') }}<span class="pg-visually-hidden">: {{ $orderReturn->name }}</span><x-polygon::icon name="chevron-right" /></a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($returns->hasPages())
            <nav class="pg-panel__section pg-panel__button-row" aria-label="{{ text('shop::admin.products.pages') }}">
                @if ($returns->previousPageUrl() !== null)<a class="pg-button pg-button--text" href="{{ $returns->previousPageUrl() }}" rel="prev">{{ text('shop::admin.products.previous') }}</a>@endif
                @if ($returns->nextPageUrl() !== null)<a class="pg-button pg-button--text" href="{{ $returns->nextPageUrl() }}" rel="next">{{ text('shop::admin.products.next') }}</a>@endif
            </nav>
        @endif
    @endif
@endsection
