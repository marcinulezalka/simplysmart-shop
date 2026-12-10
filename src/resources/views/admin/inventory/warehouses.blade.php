{{-- Sekcja „Magazyny” (Http\Controllers\Admin\WarehouseController): magazyny organizacji z kodem i znacznikami
(sprzedażowy, domyślny); z `inventory.manage` dodanie, zmiana i usunięcie pustego magazynu.
$warehouses: Collection<Models\Warehouse>, $canManage. --}}
@extends('shop::admin.layouts.panel')

@section('title', text('shop::admin.sections.warehouses.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('shop::admin.warehouses.lead') }}</p>

    @if ($canManage)
        <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('shop_admin.inventory.warehouses.store') }}">
            @csrf
            <h2 class="pg-card__title">{{ text('shop::admin.warehouses.create') }}</h2>
            @include('shop::admin.inventory.warehouse-fields', ['warehouse' => null, 'form' => 'new'])
            <p><button class="pg-button" type="submit"><x-polygon::icon name="add" />{{ text('shop::admin.actions.add') }}</button></p>
        </form>
    @endif

    <h2 class="pg-panel__heading">{{ text('shop::admin.warehouses.count', ['count' => local_number($warehouses->count())]) }}</h2>
    <ul class="pg-panel__entries">
        @foreach ($warehouses as $warehouse)
            <li class="pg-panel__entry pg-card pg-card--outlined" aria-labelledby="warehouse-{{ $warehouse->token }}">
                <div class="pg-panel__entry-head">
                    <div class="pg-panel__entry-text">
                        <h3 class="pg-panel__entry-name pg-title-medium" id="warehouse-{{ $warehouse->token }}">{{ $warehouse->name }} <span class="pg-panel__muted"><code>{{ $warehouse->code }}</code></span></h3>
                        <p class="pg-panel__entry-meta">
                            <span class="pg-badge">{{ $warehouse->is_sellable ? text('shop::admin.warehouses.sellable') : text('shop::admin.warehouses.not_sellable') }}</span>
                            @if ($warehouse->is_default)
                                <span class="pg-badge pg-badge--info">{{ text('shop::admin.warehouses.default') }}</span>
                            @endif
                        </p>
                    </div>
                </div>
                @if ($canManage)
                    <div class="pg-panel__entry-actions">
                        <details class="pg-panel__entry-details" @if (old('_form') === $warehouse->token) open @endif>
                            <summary class="pg-button pg-button--text"><x-polygon::icon name="edit" />{{ text('shop::admin.actions.edit') }}</summary>
                            <form method="POST" action="{{ route('shop_admin.inventory.warehouses.update', ['warehouse' => $warehouse->token]) }}" class="pg-panel__fields">
                                @csrf
                                @method('PUT')
                                @include('shop::admin.inventory.warehouse-fields', ['warehouse' => $warehouse, 'form' => $warehouse->token])
                                <p><button class="pg-button" type="submit"><x-polygon::icon name="save" />{{ text('shop::admin.actions.save') }}</button></p>
                            </form>
                        </details>
                        @unless ($warehouse->is_default)
                            <form method="POST" action="{{ route('shop_admin.inventory.warehouses.destroy', ['warehouse' => $warehouse->token]) }}">
                                @csrf
                                @method('DELETE')
                                <button class="pg-button pg-button--text pg-panel__danger" type="submit"><x-polygon::icon name="delete" />{{ text('shop::admin.actions.delete') }}</button>
                            </form>
                        @endunless
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
@endsection
