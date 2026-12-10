{{-- Sekcja „Kody rabatowe” (Http\Controllers\Admin\DiscountCodeController): kody organizacji z rodzajem, wartością,
progiem i okresem ważności; dodanie, zmiana i usunięcie. $codes: Collection<Models\DiscountCode>, $types. --}}
@extends('shop::admin.layouts.panel')

@php($money = \Simplysmart\Shop\Support\Money::class)

@section('title', text('shop::admin.sections.discount_codes.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('shop::admin.discounts.lead') }}</p>

    <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('shop_admin.promotions.codes.store') }}">
        @csrf
        <h2 class="pg-card__title">{{ text('shop::admin.discounts.create') }}</h2>
        @include('shop::admin.promotions.code-fields', ['code' => null, 'form' => 'new'])
        <p><button class="pg-button" type="submit"><x-polygon::icon name="add" />{{ text('shop::admin.actions.add') }}</button></p>
    </form>

    <h2 class="pg-panel__heading">{{ text('shop::admin.discounts.count', ['count' => local_number($codes->count())]) }}</h2>
    <ul class="pg-panel__entries">
        @foreach ($codes as $code)
            <li class="pg-panel__entry pg-card pg-card--outlined" aria-labelledby="code-{{ $code->token }}">
                <div class="pg-panel__entry-head">
                    <div class="pg-panel__entry-text">
                        <h3 class="pg-panel__entry-name pg-title-medium" id="code-{{ $code->token }}"><code>{{ $code->code }}</code> <span class="pg-panel__muted">{{ $code->name }}</span></h3>
                        <p class="pg-panel__entry-meta">
                            <span class="pg-badge pg-badge--info">{{ match ($code->type) {
                                \Simplysmart\Shop\Enums\DiscountType::Percent => local_number($code->value) . '%',
                                \Simplysmart\Shop\Enums\DiscountType::Amount => $money::display($code->value),
                                \Simplysmart\Shop\Enums\DiscountType::FreeShipping => $code->type->label(),
                            } }}</span>
                            @if ($code->min_order_value !== null)
                                <span class="pg-badge">{{ text('shop::admin.discounts.from', ['amount' => $money::display($code->min_order_value)]) }}</span>
                            @endif
                            @if ($code->starts_at !== null || $code->ends_at !== null)
                                <span class="pg-badge">{{ $code->starts_at !== null ? local_date($code->starts_at) : '…' }} – {{ $code->ends_at !== null ? local_date($code->ends_at) : '…' }}</span>
                            @endif
                            @unless ($code->is_active)
                                <span class="pg-badge">{{ text('shop::admin.discounts.inactive') }}</span>
                            @endunless
                        </p>
                    </div>
                </div>
                <div class="pg-panel__entry-actions">
                    <details class="pg-panel__entry-details" @if (old('_form') === $code->token) open @endif>
                        <summary class="pg-button pg-button--text"><x-polygon::icon name="edit" />{{ text('shop::admin.actions.edit') }}</summary>
                        <form method="POST" action="{{ route('shop_admin.promotions.codes.update', ['code' => $code->token]) }}" class="pg-panel__fields">
                            @csrf
                            @method('PUT')
                            @include('shop::admin.promotions.code-fields', ['code' => $code, 'form' => $code->token])
                            <p><button class="pg-button" type="submit"><x-polygon::icon name="save" />{{ text('shop::admin.actions.save') }}</button></p>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('shop_admin.promotions.codes.destroy', ['code' => $code->token]) }}">
                        @csrf
                        @method('DELETE')
                        <button class="pg-button pg-button--text pg-panel__danger" type="submit"><x-polygon::icon name="delete" />{{ text('shop::admin.actions.delete') }}</button>
                    </form>
                </div>
            </li>
        @endforeach
    </ul>
@endsection
