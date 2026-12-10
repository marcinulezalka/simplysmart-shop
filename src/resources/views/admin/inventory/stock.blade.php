{{-- Sekcja „Stany” (Http\Controllers\Admin\StockController::index): warianty organizacji ze stanem w każdym magazynie,
rezerwacjami, buforem bezpieczeństwa i dostępnością, z wyszukiwaniem i odnośnikiem do karty wariantu (ruchy). $variants: LengthAwarePaginator
<Models\Variant> z `product`, $search, $warehouses, $levels (wariant → magazyn → sztuki), $reserved, $safety, $available. --}}
@extends('shop::admin.layouts.panel')

@section('title', text('shop::admin.sections.stock.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('shop::admin.stock.lead') }}</p>

    <form class="pg-panel__section pg-panel__fields pg-panel__fields--row" method="GET" action="{{ route('shop_admin.inventory.stock.index') }}" role="search">
        <div class="pg-text-field">
            <input class="pg-text-field__input" id="stock-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder=" ">
            <label class="pg-text-field__label" for="stock-search">{{ text('shop::admin.stock.search') }}</label>
        </div>
        <p><button class="pg-button pg-button--tonal" type="submit"><x-polygon::icon name="search" />{{ text('shop::admin.products.search_action') }}</button></p>
    </form>

    <h2 class="pg-panel__heading">{{ text('shop::admin.stock.count', ['count' => local_number($variants->total())]) }}</h2>
    @if ($variants->isEmpty())
        <p class="pg-panel__muted">{{ text('shop::admin.stock.empty') }}</p>
    @else
        <div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('shop::admin.sections.stock.label') }}">
            <table class="pg-table">
                <thead>
                    <tr>
                        <th scope="col">{{ text('shop::admin.stock.variant') }}</th>
                        @foreach ($warehouses as $warehouse)
                            <th scope="col" class="pg-table__number">{{ $warehouse->code }}</th>
                        @endforeach
                        <th scope="col" class="pg-table__number">{{ text('shop::admin.stock.reserved') }}</th>
                        <th scope="col" class="pg-table__number">{{ text('shop::admin.stock.safety') }}</th>
                        <th scope="col" class="pg-table__number">{{ text('shop::admin.stock.available') }}</th>
                        <th scope="col"><span class="pg-visually-hidden">{{ text('shop::admin.stock.open') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($variants as $variant)
                        <tr>
                            <th scope="row"><code>{{ $variant->sku }}</code><br><span class="pg-panel__muted pg-body-small">{{ $variant->product?->name }} · {{ $variant->name }}</span></th>
                            @foreach ($warehouses as $warehouse)
                                <td class="pg-table__number">{{ local_number($levels[$variant->id][$warehouse->id] ?? 0) }}</td>
                            @endforeach
                            <td class="pg-table__number">{{ local_number($reserved[$variant->id] ?? 0) }}</td>
                            <td class="pg-table__number">{{ local_number($safety[$variant->id] ?? 0) }}</td>
                            <td class="pg-table__number"><strong>{{ local_number($available[$variant->id] ?? 0) }}</strong>@if ($variant->allow_backorder) <span class="pg-badge">{{ text('shop::admin.stock.backorder') }}</span>@endif</td>
                            <td class="pg-panel__actions-cell">
                                <a class="pg-button pg-button--text" href="{{ route('shop_admin.inventory.stock.show', ['variant' => $variant->token]) }}">{{ text('shop::admin.stock.open') }}<span class="pg-visually-hidden">: {{ $variant->sku }}</span><x-polygon::icon name="chevron-right" /></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($variants->hasPages())
            <nav class="pg-panel__section pg-panel__button-row" aria-label="{{ text('shop::admin.products.pages') }}">
                @if ($variants->previousPageUrl() !== null)
                    <a class="pg-button pg-button--text" href="{{ $variants->previousPageUrl() }}" rel="prev">{{ text('shop::admin.products.previous') }}</a>
                @endif
                <span class="pg-panel__muted">{{ text('shop::admin.products.page', ['page' => local_number($variants->currentPage()), 'pages' => local_number($variants->lastPage())]) }}</span>
                @if ($variants->nextPageUrl() !== null)
                    <a class="pg-button pg-button--text" href="{{ $variants->nextPageUrl() }}" rel="next">{{ text('shop::admin.products.next') }}<x-polygon::icon name="chevron-right" /></a>
                @endif
            </nav>
        @endif
    @endif
@endsection
