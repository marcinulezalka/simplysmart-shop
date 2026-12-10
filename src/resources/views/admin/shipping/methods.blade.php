{{-- Sekcja „Metody dostawy” (Http\Controllers\Admin\ShippingMethodController): metody organizacji z przewoźnikiem, cenami
per kraj i waga, pobraniem i progiem darmowej dostawy; dodanie, zmiana i usunięcie. $methods: Collection
<Models\ShippingMethod> z `rates.country`, $carriers, $countries, $locales. --}}
@extends('shop::admin.layouts.panel')

@php($money = \Simplysmart\Shop\Support\Money::class)

@section('title', text('shop::admin.sections.shipping_methods.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('shop::admin.shipping.lead') }}</p>

    <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('shop_admin.shipping.methods.store') }}">
        @csrf
        <h2 class="pg-card__title">{{ text('shop::admin.shipping.create') }}</h2>
        @include('shop::admin.shipping.method-fields', ['method' => null, 'form' => 'new'])
        <p><button class="pg-button" type="submit"><x-polygon::icon name="add" />{{ text('shop::admin.actions.add') }}</button></p>
    </form>

    <h2 class="pg-panel__heading">{{ text('shop::admin.shipping.count', ['count' => local_number($methods->count())]) }}</h2>
    <ul class="pg-panel__entries">
        @foreach ($methods as $method)
            <li class="pg-panel__entry pg-card pg-card--outlined" aria-labelledby="method-{{ $method->token }}">
                <div class="pg-panel__entry-head">
                    <div class="pg-panel__entry-text">
                        <h3 class="pg-panel__entry-name pg-title-medium" id="method-{{ $method->token }}">{{ $method->name }} <span class="pg-badge">{{ $method->carrier->label() }}</span></h3>
                        <p class="pg-panel__entry-meta">
                            @foreach ($method->rates->groupBy('country_id') as $rates)
                                <span class="pg-badge">{{ $rates->first()?->country?->translatedName() }}: {{ $rates->sortBy(fn ($rate) => $rate->max_weight ?? PHP_INT_MAX)->map(fn ($rate) => ($rate->max_weight === null ? '∞' : local_number($rate->max_weight / 1000, 1) . ' kg') . ' ' . $money::display($rate->price))->implode(', ') }}</span>
                            @endforeach
                            @if ($method->free_from !== null)
                                <span class="pg-badge pg-badge--info">{{ text('shop::admin.shipping.free_from', ['amount' => $money::display($method->free_from)]) }}</span>
                            @endif
                            @if ($method->cod_allowed)
                                <span class="pg-badge">{{ text('shop::admin.shipping.cod_fee', ['amount' => $money::display($method->cod_fee)]) }}</span>
                            @endif
                            @unless ($method->is_active)
                                <span class="pg-badge">{{ text('shop::admin.discounts.inactive') }}</span>
                            @endunless
                        </p>
                    </div>
                </div>
                <div class="pg-panel__entry-actions">
                    <details class="pg-panel__entry-details" @if (old('_form') === $method->token) open @endif>
                        <summary class="pg-button pg-button--text"><x-polygon::icon name="edit" />{{ text('shop::admin.actions.edit') }}</summary>
                        <form method="POST" action="{{ route('shop_admin.shipping.methods.update', ['method' => $method->token]) }}" class="pg-panel__fields">
                            @csrf
                            @method('PUT')
                            @include('shop::admin.shipping.method-fields', ['method' => $method, 'form' => $method->token])
                            <p><button class="pg-button" type="submit"><x-polygon::icon name="save" />{{ text('shop::admin.actions.save') }}</button></p>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('shop_admin.shipping.methods.destroy', ['method' => $method->token]) }}">
                        @csrf
                        @method('DELETE')
                        <button class="pg-button pg-button--text pg-panel__danger" type="submit"><x-polygon::icon name="delete" />{{ text('shop::admin.actions.delete') }}</button>
                    </form>
                </div>
            </li>
        @endforeach
    </ul>
@endsection
