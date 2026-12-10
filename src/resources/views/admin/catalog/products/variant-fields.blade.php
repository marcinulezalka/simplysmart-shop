{{-- Pola wariantu (dodanie i zmiana): SKU, EAN, cena brutto, cena przed obniżką, waga, bufor bezpieczeństwa stanu,
widoczność, sprzedaż bez stanu i po jednej wartości każdej cechy rozróżniającej warianty. Po błędzie walidacji wartości wracają tylko do formularza, który go wysłał ($form —
`variant-new` albo token wariantu). $variant: ?Models\Variant, $axes: Collection<Models\Feature> z `values`, $form. --}}
@php($own = old('_form') === $form)
@php($id = 'variant-' . $form)
@php($money = \Simplysmart\Shop\Support\Money::class)
@php($label = fn (string $field) => text_data('shop::' . \Simplysmart\Shop\Models\Variant::class, $field))
@php($selectedValues = $own ? (array) old('values', []) : ($variant?->featureValues->pluck('token')->all() ?? []))
<input type="hidden" name="_form" value="{{ $form }}">
<div class="pg-panel__fields pg-panel__fields--row">
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('sku')])>
        <input class="pg-text-field__input" id="{{ $id }}-sku" name="sku" value="{{ $own ? old('sku') : $variant?->sku }}" required maxlength="{{ \Simplysmart\Shop\Models\Variant::SKU_MAX_LENGTH }}" autocomplete="off" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-sku">{{ $label('sku') }}</label>
    </div>
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('ean')])>
        <input class="pg-text-field__input" id="{{ $id }}-ean" name="ean" value="{{ $own ? old('ean') : $variant?->ean }}" inputmode="numeric" maxlength="{{ \Simplysmart\Shop\Models\Variant::EAN_MAX_LENGTH }}" autocomplete="off" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-ean">{{ $label('ean') }}</label>
    </div>
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('weight')])>
        <input class="pg-text-field__input" id="{{ $id }}-weight" name="weight" type="number" min="0" max="{{ \Simplysmart\Shop\Http\Requests\Admin\AdminFormRequest::WEIGHT_MAX }}" value="{{ $own ? old('weight') : $variant?->weight }}" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-weight">{{ $label('weight') }}</label>
    </div>
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('safety_stock')])>
        <input class="pg-text-field__input" id="{{ $id }}-safety" name="safety_stock" type="number" min="0" max="{{ \Simplysmart\Shop\Models\Variant::SAFETY_STOCK_MAX }}" value="{{ $own ? old('safety_stock') : $variant?->safety_stock }}" placeholder=" " aria-describedby="{{ $id }}-safety-hint">
        <label class="pg-text-field__label" for="{{ $id }}-safety">{{ $label('safety_stock') }}</label>
        <p class="pg-text-field__supporting" id="{{ $id }}-safety-hint">{{ text('shop::admin.products.safety_stock_hint') }}</p>
    </div>
</div>
<div class="pg-panel__fields pg-panel__fields--row">
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('price')])>
        <input class="pg-text-field__input" id="{{ $id }}-price" name="price" value="{{ $own ? old('price') : $money::input($variant?->price) }}" required inputmode="decimal" autocomplete="off" placeholder=" " aria-describedby="{{ $id }}-price-hint">
        <label class="pg-text-field__label" for="{{ $id }}-price">{{ $label('price') }}</label>
        <p class="pg-text-field__supporting" id="{{ $id }}-price-hint">{{ text('shop::admin.products.price_hint') }}</p>
    </div>
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('compare_at_price')])>
        <input class="pg-text-field__input" id="{{ $id }}-compare" name="compare_at_price" value="{{ $own ? old('compare_at_price') : $money::input($variant?->compare_at_price) }}" inputmode="decimal" autocomplete="off" placeholder=" " aria-describedby="{{ $id }}-compare-hint">
        <label class="pg-text-field__label" for="{{ $id }}-compare">{{ $label('compare_at_price') }}</label>
        <p class="pg-text-field__supporting" id="{{ $id }}-compare-hint">{{ text('shop::admin.products.compare_at_hint') }}</p>
    </div>
</div>
@if ($axes->isNotEmpty())
    <fieldset class="pg-panel__fields pg-panel__fields--row">
        <legend>{{ text('shop::admin.products.variant_values') }}</legend>
        @foreach ($axes as $feature)
            <div class="pg-text-field">
                <select class="pg-text-field__input" id="{{ $id }}-{{ $feature->token }}" name="values[]">
                    <option value="">{{ text('shop::admin.products.variant_none') }}</option>
                    @foreach ($feature->values as $value)
                        <option value="{{ $value->token }}" @selected(in_array($value->token, $selectedValues, true))>{{ $value->name }}</option>
                    @endforeach
                </select>
                <label class="pg-text-field__label" for="{{ $id }}-{{ $feature->token }}">{{ $feature->name }}</label>
            </div>
        @endforeach
    </fieldset>
@endif
<div class="pg-panel__checks">
    <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="is_active" value="1" @checked($own ? old('is_active') : ($variant?->is_active ?? true))>{{ text('shop::admin.fields.is_active') }}</label>
    <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="allow_backorder" value="1" @checked($own ? old('allow_backorder') : ($variant?->allow_backorder ?? false))>{{ text_data('shop::' . \Simplysmart\Shop\Models\Variant::class, 'allow_backorder') }}</label>
</div>
