{{-- Pola kategorii (dodanie i zmiana): nazwa robocza, kategoria nadrzędna (bez samej kategorii i jej gałęzi — tę regułę
sprawdza też Catalog\CategoryManagement), kolejność, widoczność i treść w językach. Po błędzie walidacji wartości wracają
tylko do formularza, który go wysłał ($form — `new` albo token kategorii). $category: ?Models\Category, $rows, $locales,
$form. --}}
@php($own = old('_form') === $form)
@php($id = 'category-' . $form)
@php($parentToken = $own ? old('parent') : $rows->firstWhere(fn ($row) => $row->category->id === $category?->parent_id)?->category->token)
<input type="hidden" name="_form" value="{{ $form }}">
<div class="pg-panel__fields pg-panel__fields--row">
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('name')])>
        <input class="pg-text-field__input" id="{{ $id }}-name" name="name" value="{{ $own ? old('name') : $category?->name }}" required maxlength="255" autocomplete="off" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-name">{{ text('shop::admin.fields.working_name') }}</label>
    </div>
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('parent')])>
        <select class="pg-text-field__input" id="{{ $id }}-parent" name="parent">
            <option value="">{{ text('shop::admin.fields.no_parent') }}</option>
            @foreach ($rows as $row)
                @if ($category === null || $row->category->id !== $category->id)
                    <option value="{{ $row->category->token }}" @selected($parentToken === $row->category->token)>{{ $row->label() }}</option>
                @endif
            @endforeach
        </select>
        <label class="pg-text-field__label" for="{{ $id }}-parent">{{ text_data('shop::' . \Simplysmart\Shop\Models\Category::class, 'parent_id') }}</label>
    </div>
    <div class="pg-text-field">
        <input class="pg-text-field__input" id="{{ $id }}-sort" name="sort_order" type="number" min="0" max="9999" value="{{ $own ? old('sort_order') : ($category?->sort_order ?? 0) }}" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-sort">{{ text('shop::admin.fields.sort_order') }}</label>
    </div>
</div>
<div class="pg-panel__checks">
    <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="is_active" value="1" @checked($own ? old('is_active') : ($category?->is_active ?? true))>{{ text('shop::admin.fields.is_active') }}</label>
</div>
@include('shop::admin.catalog.content-fields', ['translations' => $category?->translations->keyBy('locale')->all() ?? [], 'product' => false])
