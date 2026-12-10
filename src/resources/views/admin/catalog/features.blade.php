{{-- Sekcja „Cechy” (Http\Controllers\Admin\FeatureController): cechy organizacji z kodem, znacznikami (filtr, warianty)
i wartościami; z `catalog.manage` dodanie, zmiana i usunięcie cech i wartości. $features: Collection<Models\Feature>
z `values`, $locales, $canManage. --}}
@extends('shop::admin.layouts.panel')

@section('title', text('shop::admin.sections.features.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('shop::admin.features.lead') }}</p>

    @if ($canManage)
        <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('shop_admin.catalog.features.store') }}">
            @csrf
            <h2 class="pg-card__title">{{ text('shop::admin.features.create') }}</h2>
            @include('shop::admin.catalog.features.fields', ['record' => null, 'value' => false, 'form' => 'new'])
            <p><button class="pg-button" type="submit"><x-polygon::icon name="add" />{{ text('shop::admin.actions.add') }}</button></p>
        </form>
    @endif

    <h2 class="pg-panel__heading">{{ text('shop::admin.features.count', ['count' => local_number($features->count())]) }}</h2>
    @if ($features->isEmpty())
        <p class="pg-panel__muted">{{ text('shop::admin.features.empty') }}</p>
    @else
        <ul class="pg-panel__entries">
            @foreach ($features as $feature)
                <li class="pg-panel__entry pg-card pg-card--outlined" aria-labelledby="feature-{{ $feature->token }}">
                    <div class="pg-panel__entry-head">
                        <div class="pg-panel__entry-text">
                            <h3 class="pg-panel__entry-name pg-title-medium" id="feature-{{ $feature->token }}">{{ $feature->name }} <span class="pg-panel__muted"><code>{{ $feature->code }}</code></span></h3>
                            <p class="pg-panel__entry-meta">
                                @if ($feature->is_variant_axis)
                                    <span class="pg-badge pg-badge--info">{{ text('shop::admin.features.variant_axis') }}</span>
                                @endif
                                @if ($feature->is_filterable)
                                    <span class="pg-badge">{{ text('shop::admin.features.filterable') }}</span>
                                @endif
                            </p>
                            <h4 class="pg-title-small">{{ text('shop::admin.features.values') }}</h4>
                            @if ($feature->values->isEmpty())
                                <p class="pg-panel__muted">{{ text('shop::admin.features.no_values') }}</p>
                            @else
                                <ul class="pg-panel__entries">
                                    @foreach ($feature->values as $value)
                                        <li class="pg-panel__entry-meta">
                                            <span class="pg-badge">{{ $value->name }}@if ($value->color !== null) · {{ $value->color }}@endif</span>
                                            <code class="pg-panel__muted">{{ $value->code }}</code>
                                            @if ($canManage)
                                                <details class="pg-panel__entry-details" @if (old('_form') === $value->token) open @endif>
                                                    <summary class="pg-button pg-button--text"><x-polygon::icon name="edit" />{{ text('shop::admin.actions.edit') }}</summary>
                                                    <form method="POST" action="{{ route('shop_admin.catalog.features.values.update', ['value' => $value->token]) }}" class="pg-panel__fields">
                                                        @csrf
                                                        @method('PUT')
                                                        @include('shop::admin.catalog.features.fields', ['record' => $value, 'value' => true, 'form' => $value->token])
                                                        <p><button class="pg-button" type="submit"><x-polygon::icon name="save" />{{ text('shop::admin.actions.save') }}</button></p>
                                                    </form>
                                                </details>
                                                <form method="POST" action="{{ route('shop_admin.catalog.features.values.destroy', ['value' => $value->token]) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="pg-button pg-button--text pg-panel__danger" type="submit"><x-polygon::icon name="delete" />{{ text('shop::admin.actions.delete') }}</button>
                                                </form>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                    @if ($canManage)
                        <div class="pg-panel__entry-actions">
                            <details class="pg-panel__entry-details" @if (old('_form') === 'value-' . $feature->token) open @endif>
                                <summary class="pg-button pg-button--text"><x-polygon::icon name="add" />{{ text('shop::admin.features.add_value') }}</summary>
                                <form method="POST" action="{{ route('shop_admin.catalog.features.values.store', ['feature' => $feature->token]) }}" class="pg-panel__fields">
                                    @csrf
                                    @include('shop::admin.catalog.features.fields', ['record' => null, 'value' => true, 'form' => 'value-' . $feature->token])
                                    <p><button class="pg-button" type="submit"><x-polygon::icon name="add" />{{ text('shop::admin.actions.add') }}</button></p>
                                </form>
                            </details>
                            <details class="pg-panel__entry-details" @if (old('_form') === $feature->token) open @endif>
                                <summary class="pg-button pg-button--text"><x-polygon::icon name="edit" />{{ text('shop::admin.actions.edit') }}</summary>
                                <form method="POST" action="{{ route('shop_admin.catalog.features.update', ['feature' => $feature->token]) }}" class="pg-panel__fields">
                                    @csrf
                                    @method('PUT')
                                    @include('shop::admin.catalog.features.fields', ['record' => $feature, 'value' => false, 'form' => $feature->token])
                                    <p><button class="pg-button" type="submit"><x-polygon::icon name="save" />{{ text('shop::admin.actions.save') }}</button></p>
                                </form>
                            </details>
                            <form method="POST" action="{{ route('shop_admin.catalog.features.destroy', ['feature' => $feature->token]) }}">
                                @csrf
                                @method('DELETE')
                                <button class="pg-button pg-button--text pg-panel__danger" type="submit"><x-polygon::icon name="delete" />{{ text('shop::admin.actions.delete') }}</button>
                            </form>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
@endsection
