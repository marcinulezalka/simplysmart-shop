{{-- Pola magazynu (dodanie i zmiana): nazwa, kod, kolejność, sprzedażowy i domyślny. Po błędzie walidacji wartości wracają
tylko do formularza, który go wysłał ($form — `new` albo token magazynu). $warehouse: ?Models\Warehouse, $form. --}}
@php($own = old('_form') === $form)
@php($id = 'warehouse-' . $form)
@php($label = fn (string $field) => text_data('shop::' . \Simplysmart\Shop\Models\Warehouse::class, $field))
<input type="hidden" name="_form" value="{{ $form }}">
<div class="pg-panel__fields pg-panel__fields--row">
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('name')])>
        <input class="pg-text-field__input" id="{{ $id }}-name" name="name" value="{{ $own ? old('name') : $warehouse?->name }}" required maxlength="255" autocomplete="off" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-name">{{ $label('name') }}</label>
    </div>
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('code')])>
        <input class="pg-text-field__input" id="{{ $id }}-code" name="code" value="{{ $own ? old('code') : $warehouse?->code }}" required maxlength="{{ \Simplysmart\Shop\Models\Warehouse::CODE_MAX_LENGTH }}" autocomplete="off" placeholder=" " aria-describedby="{{ $id }}-code-hint">
        <label class="pg-text-field__label" for="{{ $id }}-code">{{ $label('code') }}</label>
        <p class="pg-text-field__supporting" id="{{ $id }}-code-hint">{{ text('shop::admin.warehouses.code_hint') }}</p>
    </div>
    <div class="pg-text-field">
        <input class="pg-text-field__input" id="{{ $id }}-sort" name="sort_order" type="number" min="0" max="9999" value="{{ $own ? old('sort_order') : ($warehouse?->sort_order ?? 0) }}" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-sort">{{ text('shop::admin.fields.sort_order') }}</label>
    </div>
</div>
<div class="pg-panel__checks">
    <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="is_sellable" value="1" @checked($own ? old('is_sellable') : ($warehouse?->is_sellable ?? true))>{{ $label('is_sellable') }}</label>
    <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="is_default" value="1" @checked($own ? old('is_default') : ($warehouse?->is_default ?? false))>{{ $label('is_default') }}</label>
</div>
