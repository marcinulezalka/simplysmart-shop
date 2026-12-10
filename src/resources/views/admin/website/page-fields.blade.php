{{-- Pola strony witryny (dodanie i zmiana): nazwa robocza, kolejność, publikacja, strona główna i treść w językach
sklepu (nazwa — tytuł strony, opis — wstęp pod tytułem, slug, SEO). Po błędzie walidacji wartości wracają tylko do
formularza, który go wysłał ($form — `new` albo token strony). $page: ?Models\Page, $locales, $form. --}}
@php($own = old('_form') === $form)
@php($id = 'page-' . $form)
<input type="hidden" name="_form" value="{{ $form }}">
<div class="pg-panel__fields pg-panel__fields--row">
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('name')])>
        <input class="pg-text-field__input" id="{{ $id }}-name" name="name" value="{{ $own ? old('name') : $page?->name }}" required maxlength="255" autocomplete="off" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-name">{{ text('shop::admin.fields.working_name') }}</label>
    </div>
    <div class="pg-text-field">
        <input class="pg-text-field__input" id="{{ $id }}-sort" name="sort_order" type="number" min="0" max="9999" value="{{ $own ? old('sort_order') : ($page?->sort_order ?? 0) }}" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-sort">{{ text('shop::admin.fields.sort_order') }}</label>
    </div>
</div>
<div class="pg-panel__checks">
    <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="is_active" value="1" @checked($own ? old('is_active') : ($page?->is_active ?? true))>{{ text('shop::admin.pages.published') }}</label>
    <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="is_default" value="1" @checked($own ? old('is_default') : ($page?->is_default ?? false))>{{ text('shop::admin.pages.home') }}</label>
</div>
@include('shop::admin.catalog.content-fields', [
    'locales' => $locales,
    'id' => $id,
    'own' => $own,
    'translations' => $page?->translations->keyBy('locale')->all() ?? [],
    'product' => false,
])
