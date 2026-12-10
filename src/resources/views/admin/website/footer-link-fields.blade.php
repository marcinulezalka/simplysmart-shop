{{-- Pola odnośnika stopki (dodanie i zmiana): etykiety w językach sklepu (`names[<język>]`), cel — strona witryny albo
adres, kolejność i widoczność. Po błędzie walidacji wartości wracają tylko do formularza, który go wysłał ($form).
$link: ?Models\FooterLink, $pages (Collection<Models\Page>), $locales, $form. --}}
@php($own = old('_form') === $form)
@php($id = 'footer-link-' . $form)
@php($label = fn (string $field) => text_data('shop::' . \Simplysmart\Shop\Models\FooterLink::class, $field))
@php($selected = $own ? old('page') : $link?->page?->token)
<input type="hidden" name="_form" value="{{ $form }}">
<div class="pg-panel__fields pg-panel__fields--row">
    @foreach ($locales as $index => $locale)
        <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has("names.{$locale}")])>
            <input class="pg-text-field__input" id="{{ $id }}-name-{{ $locale }}" name="names[{{ $locale }}]" value="{{ $own ? old("names.{$locale}") : ($link?->json_i18n[$locale] ?? ($index === 0 ? $link?->name : null)) }}" maxlength="255" autocomplete="off" placeholder=" " @if ($index === 0) required @endif>
            <label class="pg-text-field__label" for="{{ $id }}-name-{{ $locale }}">{{ text('shop::admin.footer.label') }} ({{ strtoupper($locale) }})</label>
        </div>
    @endforeach
</div>
<div class="pg-panel__fields pg-panel__fields--row">
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('page')])>
        <select class="pg-text-field__input" id="{{ $id }}-page" name="page">
            <option value="">{{ text('shop::admin.footer.no_page') }}</option>
            @foreach ($pages as $page)
                <option value="{{ $page->token }}" @selected($selected === $page->token)>{{ $page->name }}</option>
            @endforeach
        </select>
        <label class="pg-text-field__label" for="{{ $id }}-page">{{ $label('page_id') }}</label>
    </div>
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('url')])>
        <input class="pg-text-field__input" id="{{ $id }}-url" name="url" value="{{ $own ? old('url') : $link?->url }}" maxlength="500" autocomplete="off" placeholder=" " aria-describedby="{{ $id }}-url-hint">
        <label class="pg-text-field__label" for="{{ $id }}-url">{{ $label('url') }}</label>
        <p class="pg-text-field__supporting" id="{{ $id }}-url-hint">{{ text('shop::admin.footer.url_hint') }}</p>
    </div>
    <div class="pg-text-field">
        <input class="pg-text-field__input" id="{{ $id }}-sort" name="sort_order" type="number" min="0" max="9999" value="{{ $own ? old('sort_order') : ($link?->sort_order ?? 0) }}" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-sort">{{ text('shop::admin.fields.sort_order') }}</label>
    </div>
</div>
<div class="pg-panel__checks">
    <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="is_active" value="1" @checked($own ? old('is_active') : ($link?->is_active ?? true))>{{ text('shop::admin.footer.visible') }}</label>
</div>
