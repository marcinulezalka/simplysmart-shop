{{-- Pola metody dostawy (dodanie i zmiana): nazwy w językach sklepu, przewoźnik i usługa, punkt odbioru, pobranie
z dopłatą, darmowa dostawa od kwoty, domyślna paczka, kolejność i widoczność oraz ceny per kraj z progami wagowymi
(istniejące wiersze i ShippingMethodController::EMPTY_RATE_ROWS pustych). Po błędzie walidacji wartości wracają tylko do
formularza, który go wysłał ($form — `new` albo token metody). $method: ?Models\ShippingMethod (z `rates`), $carriers,
$countries, $locales, $form. --}}
@php($own = old('_form') === $form)
@php($id = 'method-' . $form)
@php($money = \Simplysmart\Shop\Support\Money::class)
@php($label = fn (string $field) => text_data('shop::' . \Simplysmart\Shop\Models\ShippingMethod::class, $field))
@php($value = fn (string $field, mixed $current) => $own ? old($field) : $current)
@php($rates = $own ? array_values((array) old('rates', [])) : ($method?->rates->sortBy([['country_id', 'asc'], ['max_weight', 'asc']])->map(fn ($rate) => ['country' => $rate->country?->token, 'max_weight' => $rate->max_weight, 'price' => $money::input($rate->price)])->values()->all() ?? []))
@php($rates = [...$rates, ...array_fill(0, \Simplysmart\Shop\Http\Controllers\Admin\ShippingMethodController::EMPTY_RATE_ROWS, ['country' => null, 'max_weight' => null, 'price' => null])])
<input type="hidden" name="_form" value="{{ $form }}">
<div class="pg-panel__fields pg-panel__fields--row">
    @foreach ($locales as $index => $locale)
        <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('names.' . $locale)])>
            <input class="pg-text-field__input" id="{{ $id }}-name-{{ $locale }}" name="names[{{ $locale }}]" value="{{ $own ? old('names.' . $locale) : ($method?->json_i18n[$locale] ?? ($index === 0 ? $method?->name : null)) }}" maxlength="255" autocomplete="off" placeholder=" " @if ($index === 0) required @endif>
            <label class="pg-text-field__label" for="{{ $id }}-name-{{ $locale }}">{{ text('shop::admin.fields.name') }} ({{ $locale }})</label>
        </div>
    @endforeach
</div>
<div class="pg-panel__fields pg-panel__fields--row">
    <div class="pg-text-field">
        <select class="pg-text-field__input" id="{{ $id }}-carrier" name="carrier" required>
            @foreach ($carriers as $carrier)
                <option value="{{ $carrier->value }}" @selected($value('carrier', $method?->carrier->value) === $carrier->value)>{{ $carrier->label() }}</option>
            @endforeach
        </select>
        <label class="pg-text-field__label" for="{{ $id }}-carrier">{{ $label('carrier') }}</label>
    </div>
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('carrier_service')])>
        <input class="pg-text-field__input" id="{{ $id }}-service" name="carrier_service" value="{{ $value('carrier_service', $method?->carrier_service) }}" maxlength="64" autocomplete="off" placeholder=" " aria-describedby="{{ $id }}-service-hint">
        <label class="pg-text-field__label" for="{{ $id }}-service">{{ $label('carrier_service') }}</label>
        <p class="pg-text-field__supporting" id="{{ $id }}-service-hint">{{ text('shop::admin.shipping.service_hint') }}</p>
    </div>
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('free_from')])>
        <input class="pg-text-field__input" id="{{ $id }}-free" name="free_from" value="{{ $value('free_from', $money::input($method?->free_from)) }}" inputmode="decimal" autocomplete="off" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-free">{{ $label('free_from') }}</label>
    </div>
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('cod_fee')])>
        <input class="pg-text-field__input" id="{{ $id }}-cod-fee" name="cod_fee" value="{{ $value('cod_fee', $money::input($method?->cod_fee)) }}" inputmode="decimal" autocomplete="off" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-cod-fee">{{ $label('cod_fee') }}</label>
    </div>
</div>
<div class="pg-panel__fields pg-panel__fields--row">
    @foreach (['parcel_length', 'parcel_width', 'parcel_height'] as $field)
        <div class="pg-text-field">
            <input class="pg-text-field__input" id="{{ $id }}-{{ $field }}" name="{{ $field }}" type="number" min="1" max="300" value="{{ $value($field, $method?->getAttribute($field)) }}" placeholder=" ">
            <label class="pg-text-field__label" for="{{ $id }}-{{ $field }}">{{ $label($field) }}</label>
        </div>
    @endforeach
    <div class="pg-text-field">
        <select class="pg-text-field__input" id="{{ $id }}-template" name="parcel_template">
            <option value="">—</option>
            @foreach (\Simplysmart\Shop\Models\ShippingMethod::PARCEL_TEMPLATES as $template)
                <option value="{{ $template }}" @selected($value('parcel_template', $method?->parcel_template) === $template)>{{ text('shop::admin.shipping.templates.' . $template) }}</option>
            @endforeach
        </select>
        <label class="pg-text-field__label" for="{{ $id }}-template">{{ $label('parcel_template') }}</label>
    </div>
    <div class="pg-text-field">
        <input class="pg-text-field__input" id="{{ $id }}-sort" name="sort_order" type="number" min="0" max="9999" value="{{ $value('sort_order', $method?->sort_order ?? 0) }}" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-sort">{{ text('shop::admin.fields.sort_order') }}</label>
    </div>
</div>
<div class="pg-panel__checks">
    <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="requires_point" value="1" @checked($value('requires_point', $method?->requires_point ?? false))>{{ $label('requires_point') }}</label>
    <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="cod_allowed" value="1" @checked($value('cod_allowed', $method?->cod_allowed ?? false))>{{ $label('cod_allowed') }}</label>
    <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="is_active" value="1" @checked($value('is_active', $method?->is_active ?? true))>{{ text('shop::admin.fields.is_active') }}</label>
</div>
<fieldset class="pg-panel__fields">
    <legend>{{ text('shop::admin.shipping.rates') }}</legend>
    <p class="pg-panel__muted">{{ text('shop::admin.shipping.rates_hint') }}</p>
    @foreach ($rates as $index => $rate)
        <div class="pg-panel__fields pg-panel__fields--row">
            <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('rates.' . $index . '.country')])>
                <select class="pg-text-field__input" id="{{ $id }}-rate-{{ $index }}-country" name="rates[{{ $index }}][country]">
                    <option value="">—</option>
                    @foreach ($countries as $country)
                        <option value="{{ $country->token }}" @selected(($rate['country'] ?? null) === $country->token)>{{ $country->translatedName() }}</option>
                    @endforeach
                </select>
                <label class="pg-text-field__label" for="{{ $id }}-rate-{{ $index }}-country">{{ text_data('shop::' . \Simplysmart\Shop\Models\ShippingRate::class, 'country_id') }}</label>
            </div>
            <div class="pg-text-field">
                <input class="pg-text-field__input" id="{{ $id }}-rate-{{ $index }}-weight" name="rates[{{ $index }}][max_weight]" type="number" min="1" value="{{ $rate['max_weight'] ?? '' }}" placeholder=" ">
                <label class="pg-text-field__label" for="{{ $id }}-rate-{{ $index }}-weight">{{ text_data('shop::' . \Simplysmart\Shop\Models\ShippingRate::class, 'max_weight') }}</label>
            </div>
            <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('rates.' . $index . '.price')])>
                <input class="pg-text-field__input" id="{{ $id }}-rate-{{ $index }}-price" name="rates[{{ $index }}][price]" value="{{ $rate['price'] ?? '' }}" inputmode="decimal" placeholder=" ">
                <label class="pg-text-field__label" for="{{ $id }}-rate-{{ $index }}-price">{{ text_data('shop::' . \Simplysmart\Shop\Models\ShippingRate::class, 'price') }}</label>
            </div>
        </div>
    @endforeach
</fieldset>
