{{-- Karta stanu wariantu (Http\Controllers\Admin\StockController::show): stan w magazynach, rezerwacje, bufor
bezpieczeństwa i dostępność,
z `inventory.manage` ruch (przyjęcie, wydanie, korekta) i przesunięcie, oraz dziennik ostatnich ruchów. $variant
(z `product`), $warehouses, $levels (magazyn → sztuki), $reserved, $safety, $available, $movements, $types, $canManage. --}}
@extends('shop::admin.layouts.panel')

@section('title', $variant->sku)

@section('content')
    @php($movementLabel = fn (string $field) => text_data('shop::' . \Simplysmart\Shop\Models\StockMovement::class, $field))
    @php($default = $warehouses->firstWhere('is_default', true) ?? $warehouses->first())
    <p><a class="pg-button pg-button--text" href="{{ route('shop_admin.inventory.stock.index') }}">{{ text('shop::admin.stock.back') }}</a></p>
    <p class="pg-panel__lead pg-body-large">{{ $variant->product?->name }} · {{ $variant->name }}@if ($variant->allow_backorder) <span class="pg-badge">{{ text('shop::admin.stock.backorder') }}</span>@endif</p>

    <h2 class="pg-panel__heading">{{ text('shop::admin.stock.levels') }}</h2>
    <div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('shop::admin.stock.levels') }}">
        <table class="pg-table">
            <tbody>
                @foreach ($warehouses as $warehouse)
                    <tr>
                        <th scope="row">{{ $warehouse->name }} <span class="pg-panel__muted"><code>{{ $warehouse->code }}</code></span>@unless ($warehouse->is_sellable) <span class="pg-badge">{{ text('shop::admin.warehouses.not_sellable') }}</span>@endunless</th>
                        <td class="pg-table__number">{{ local_number($levels[$warehouse->id] ?? 0) }}</td>
                    </tr>
                @endforeach
                <tr>
                    <th scope="row">{{ text('shop::admin.stock.reserved') }}</th>
                    <td class="pg-table__number">{{ local_number($reserved) }}</td>
                </tr>
                <tr>
                    <th scope="row">{{ text('shop::admin.stock.safety') }}</th>
                    <td class="pg-table__number">{{ local_number($safety) }}</td>
                </tr>
                <tr>
                    <th scope="row"><strong>{{ text('shop::admin.stock.available') }}</strong></th>
                    <td class="pg-table__number"><strong>{{ local_number($available) }}</strong></td>
                </tr>
            </tbody>
        </table>
    </div>

    @if ($canManage)
        @php($own = old('_form') === 'movement')
        <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('shop_admin.inventory.stock.movements.store', ['variant' => $variant->token]) }}">
            @csrf
            <input type="hidden" name="_form" value="movement">
            <h2 class="pg-card__title">{{ text('shop::admin.stock.movement') }}</h2>
            <p class="pg-card__text">{{ text('shop::admin.stock.movement_hint') }}</p>
            <div class="pg-panel__fields pg-panel__fields--row">
                <div class="pg-text-field">
                    <select class="pg-text-field__input" id="movement-type" name="type" required>
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected($own && old('type') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                    <label class="pg-text-field__label" for="movement-type">{{ $movementLabel('type') }}</label>
                </div>
                <div class="pg-text-field">
                    <select class="pg-text-field__input" id="movement-warehouse" name="warehouse" required>
                        @foreach ($warehouses as $warehouse)
                            <option value="{{ $warehouse->token }}" @selected(($own ? old('warehouse') : $default?->token) === $warehouse->token)>{{ $warehouse->name }}</option>
                        @endforeach
                    </select>
                    <label class="pg-text-field__label" for="movement-warehouse">{{ text('shop::admin.stock.warehouse') }}</label>
                </div>
                <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('quantity')])>
                    <input class="pg-text-field__input" id="movement-quantity" name="quantity" type="number" min="0" max="{{ \Simplysmart\Shop\Http\Requests\Admin\StockMovementRequest::QUANTITY_MAX }}" value="{{ $own ? old('quantity') : '' }}" required placeholder=" ">
                    <label class="pg-text-field__label" for="movement-quantity">{{ text('shop::admin.stock.quantity') }}</label>
                </div>
            </div>
            @include('shop::admin.inventory.movement-notes', ['id' => 'movement', 'own' => $own])
            <p><button class="pg-button" type="submit"><x-polygon::icon name="save" />{{ text('shop::admin.stock.record') }}</button></p>
        </form>

        @if ($warehouses->count() > 1)
            @php($own = old('_form') === 'transfer')
            <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('shop_admin.inventory.stock.transfers.store', ['variant' => $variant->token]) }}">
                @csrf
                <input type="hidden" name="_form" value="transfer">
                <h2 class="pg-card__title">{{ text('shop::admin.stock.transfer') }}</h2>
                <div class="pg-panel__fields pg-panel__fields--row">
                    @foreach (['from' => $default?->token, 'to' => $warehouses->firstWhere('token', '!=', $default?->token)?->token] as $field => $preselected)
                        <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has($field)])>
                            <select class="pg-text-field__input" id="transfer-{{ $field }}" name="{{ $field }}" required>
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse->token }}" @selected(($own ? old($field) : $preselected) === $warehouse->token)>{{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                            <label class="pg-text-field__label" for="transfer-{{ $field }}">{{ text('shop::admin.stock.' . $field) }}</label>
                        </div>
                    @endforeach
                    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('quantity')])>
                        <input class="pg-text-field__input" id="transfer-quantity" name="quantity" type="number" min="1" max="{{ \Simplysmart\Shop\Http\Requests\Admin\StockMovementRequest::QUANTITY_MAX }}" value="{{ $own ? old('quantity') : '' }}" required placeholder=" ">
                        <label class="pg-text-field__label" for="transfer-quantity">{{ text('shop::admin.stock.quantity') }}</label>
                    </div>
                </div>
                @include('shop::admin.inventory.movement-notes', ['id' => 'transfer', 'own' => $own])
                <p><button class="pg-button pg-button--tonal" type="submit"><x-polygon::icon name="publish" />{{ text('shop::admin.stock.move') }}</button></p>
            </form>
        @endif
    @endif

    <h2 class="pg-panel__heading">{{ text('shop::admin.stock.journal', ['count' => local_number(\Simplysmart\Shop\Queries\StockList::MOVEMENTS)]) }}</h2>
    @if ($movements->isEmpty())
        <p class="pg-panel__muted">{{ text('shop::admin.stock.no_movements') }}</p>
    @else
        <div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('shop::admin.stock.journal', ['count' => local_number(\Simplysmart\Shop\Queries\StockList::MOVEMENTS)]) }}">
            <table class="pg-table">
                <thead>
                    <tr>
                        <th scope="col">{{ $movementLabel('created_at') }}</th>
                        <th scope="col">{{ $movementLabel('type') }}</th>
                        <th scope="col">{{ $movementLabel('warehouse_id') }}</th>
                        <th scope="col" class="pg-table__number">{{ $movementLabel('quantity') }}</th>
                        <th scope="col" class="pg-table__number">{{ $movementLabel('balance') }}</th>
                        <th scope="col">{{ $movementLabel('reference') }}</th>
                        <th scope="col">{{ $movementLabel('note') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($movements as $movement)
                        <tr>
                            <td>{{ $movement->created_at === null ? '' : local_date($movement->created_at) . ' ' . $movement->created_at->format('H:i') }}</td>
                            <td>{{ $movement->type->label() }}</td>
                            <td>{{ $movement->warehouse?->code }}</td>
                            <td class="pg-table__number">{{ ($movement->quantity > 0 ? '+' : '') . local_number($movement->quantity) }}</td>
                            <td class="pg-table__number">{{ local_number($movement->balance) }}</td>
                            <td>{{ $movement->reference }}</td>
                            <td>{{ $movement->note }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
