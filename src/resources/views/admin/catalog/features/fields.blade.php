{{-- Pola cechy albo wartości cechy (dodanie i zmiana): nazwy w językach sklepu (`names[<język>]`, domyślny wymagany),
kod, kolejność oraz — dla cechy — filtr i oś wariantów, dla wartości — kolor próbnika. Po błędzie walidacji wartości
wracają tylko do formularza, który go wysłał ($form). $record: ?Models\Feature|?Models\FeatureValue, $value (bool —
formularz wartości), $locales, $form. --}}
@php($own = old('_form') === $form)
@php($id = 'feature-' . $form)
<input type="hidden" name="_form" value="{{ $form }}">
<div class="pg-panel__fields pg-panel__fields--row">
    @foreach ($locales as $index => $locale)
        <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has("names.{$locale}")])>
            <input class="pg-text-field__input" id="{{ $id }}-name-{{ $locale }}" name="names[{{ $locale }}]" value="{{ $own ? old("names.{$locale}") : ($record?->json_i18n[$locale] ?? ($index === 0 ? $record?->name : null)) }}" maxlength="255" autocomplete="off" placeholder=" " @if ($index === 0) required @endif>
            <label class="pg-text-field__label" for="{{ $id }}-name-{{ $locale }}">{{ text('shop::admin.fields.name') }} ({{ strtoupper($locale) }})</label>
        </div>
    @endforeach
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('code')])>
        <input class="pg-text-field__input" id="{{ $id }}-code" name="code" value="{{ $own ? old('code') : $record?->code }}" maxlength="{{ \Simplysmart\Shop\Models\CatalogColumns::CODE_MAX_LENGTH }}" autocomplete="off" placeholder=" " aria-describedby="{{ $id }}-code-hint">
        <label class="pg-text-field__label" for="{{ $id }}-code">{{ text_data('shop::' . \Simplysmart\Shop\Models\Feature::class, 'code') }}</label>
        <p class="pg-text-field__supporting" id="{{ $id }}-code-hint">{{ text('shop::admin.fields.code_hint') }}</p>
    </div>
    <div class="pg-text-field">
        <input class="pg-text-field__input" id="{{ $id }}-sort" name="sort_order" type="number" min="0" max="9999" value="{{ $own ? old('sort_order') : ($record?->sort_order ?? 0) }}" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-sort">{{ text('shop::admin.fields.sort_order') }}</label>
    </div>
    @if ($value)
        <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('color')])>
            <input class="pg-text-field__input" id="{{ $id }}-color" name="color" value="{{ $own ? old('color') : $record?->color }}" maxlength="7" pattern="#[0-9a-fA-F]{6}" autocomplete="off" placeholder="#000000">
            <label class="pg-text-field__label" for="{{ $id }}-color">{{ text('shop::admin.features.color') }}</label>
        </div>
    @endif
</div>
@unless ($value)
    <div class="pg-panel__checks">
        <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="is_filterable" value="1" @checked($own ? old('is_filterable') : $record?->is_filterable)>{{ text_data('shop::' . \Simplysmart\Shop\Models\Feature::class, 'is_filterable') }}</label>
        <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="is_variant_axis" value="1" @checked($own ? old('is_variant_axis') : $record?->is_variant_axis)>{{ text_data('shop::' . \Simplysmart\Shop\Models\Feature::class, 'is_variant_axis') }}</label>
    </div>
@endunless
