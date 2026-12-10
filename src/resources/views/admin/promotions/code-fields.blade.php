{{-- Pola kodu rabatowego (dodanie i zmiana): opis, kod, rodzaj, wartość (procent albo kwota w złotych; przy darmowej
dostawie pomijana), próg wartości produktów, okres ważności i włączenie. Po błędzie walidacji wartości wracają tylko do
formularza, który go wysłał ($form — `new` albo token kodu). $code: ?Models\DiscountCode, $types, $form. --}}
@php($own = old('_form') === $form)
@php($id = 'code-' . $form)
@php($money = \Simplysmart\Shop\Support\Money::class)
@php($label = fn (string $field) => text_data('shop::' . \Simplysmart\Shop\Models\DiscountCode::class, $field))
@php($amount = $code === null ? '' : ($code->type === \Simplysmart\Shop\Enums\DiscountType::Amount ? $money::input($code->value) : ($code->value > 0 ? (string) $code->value : '')))
@php($dateTime = fn (?\DateTimeInterface $date) => $date?->format('Y-m-d\TH:i'))
<input type="hidden" name="_form" value="{{ $form }}">
<div class="pg-panel__fields pg-panel__fields--row">
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('code')])>
        <input class="pg-text-field__input" id="{{ $id }}-code" name="code" value="{{ $own ? old('code') : $code?->code }}" required maxlength="{{ \Simplysmart\Shop\Models\DiscountCode::CODE_MAX_LENGTH }}" autocomplete="off" placeholder=" " aria-describedby="{{ $id }}-code-hint">
        <label class="pg-text-field__label" for="{{ $id }}-code">{{ $label('code') }}</label>
        <p class="pg-text-field__supporting" id="{{ $id }}-code-hint">{{ text('shop::admin.discounts.code_hint') }}</p>
    </div>
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('name')])>
        <input class="pg-text-field__input" id="{{ $id }}-name" name="name" value="{{ $own ? old('name') : $code?->name }}" required maxlength="255" autocomplete="off" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-name">{{ $label('name') }}</label>
    </div>
</div>
<div class="pg-panel__fields pg-panel__fields--row">
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('type')])>
        <select class="pg-text-field__input" id="{{ $id }}-type" name="type" required>
            @foreach ($types as $type)
                <option value="{{ $type->value }}" @selected(($own ? old('type') : $code?->type->value) === $type->value)>{{ $type->label() }}</option>
            @endforeach
        </select>
        <label class="pg-text-field__label" for="{{ $id }}-type">{{ $label('type') }}</label>
    </div>
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('amount')])>
        <input class="pg-text-field__input" id="{{ $id }}-amount" name="amount" value="{{ $own ? old('amount') : $amount }}" inputmode="decimal" autocomplete="off" placeholder=" " aria-describedby="{{ $id }}-amount-hint">
        <label class="pg-text-field__label" for="{{ $id }}-amount">{{ $label('value') }}</label>
        <p class="pg-text-field__supporting" id="{{ $id }}-amount-hint">{{ text('shop::admin.discounts.value_hint') }}</p>
    </div>
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('min_order_value')])>
        <input class="pg-text-field__input" id="{{ $id }}-min" name="min_order_value" value="{{ $own ? old('min_order_value') : $money::input($code?->min_order_value) }}" inputmode="decimal" autocomplete="off" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-min">{{ $label('min_order_value') }}</label>
    </div>
</div>
<div class="pg-panel__fields pg-panel__fields--row">
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('starts_at')])>
        <input class="pg-text-field__input" id="{{ $id }}-starts" name="starts_at" type="datetime-local" value="{{ $own ? old('starts_at') : $dateTime($code?->starts_at) }}" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-starts">{{ $label('starts_at') }}</label>
    </div>
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('ends_at')])>
        <input class="pg-text-field__input" id="{{ $id }}-ends" name="ends_at" type="datetime-local" value="{{ $own ? old('ends_at') : $dateTime($code?->ends_at) }}" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-ends">{{ $label('ends_at') }}</label>
    </div>
</div>
<div class="pg-panel__checks">
    <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="is_active" value="1" @checked($own ? old('is_active') : ($code?->is_active ?? true))>{{ text('shop::admin.fields.is_active') }}</label>
</div>
