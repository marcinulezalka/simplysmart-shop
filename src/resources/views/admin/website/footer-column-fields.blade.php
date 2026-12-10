{{-- Pola kolumny stopki (dodanie i zmiana): nagłówek w językach sklepu (`names[<język>]`, domyślny wymagany),
kolejność i widoczność. $column: ?Models\FooterColumn, $locales, $form. --}}
@php($own = old('_form') === $form)
@php($id = 'footer-column-' . $form)
<input type="hidden" name="_form" value="{{ $form }}">
<div class="pg-panel__fields pg-panel__fields--row">
    @foreach ($locales as $index => $locale)
        <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has("names.{$locale}")])>
            <input class="pg-text-field__input" id="{{ $id }}-name-{{ $locale }}" name="names[{{ $locale }}]" value="{{ $own ? old("names.{$locale}") : ($column?->json_i18n[$locale] ?? ($index === 0 ? $column?->name : null)) }}" maxlength="255" autocomplete="off" placeholder=" " @if ($index === 0) required @endif>
            <label class="pg-text-field__label" for="{{ $id }}-name-{{ $locale }}">{{ text('shop::admin.footer.heading') }} ({{ strtoupper($locale) }})</label>
        </div>
    @endforeach
    <div class="pg-text-field">
        <input class="pg-text-field__input" id="{{ $id }}-sort" name="sort_order" type="number" min="0" max="9999" value="{{ $own ? old('sort_order') : ($column?->sort_order ?? 0) }}" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-sort">{{ text('shop::admin.fields.sort_order') }}</label>
    </div>
</div>
<div class="pg-panel__checks">
    <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="is_active" value="1" @checked($own ? old('is_active') : ($column?->is_active ?? true))>{{ text('shop::admin.footer.visible') }}</label>
</div>
