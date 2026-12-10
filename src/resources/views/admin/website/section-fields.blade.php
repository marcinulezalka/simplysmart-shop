{{-- Pola sekcji strony (dodanie i zmiana). Wspólne dla wszystkich rodzajów — podpowiedź pod rodzajem mówi, których pól
używa: rodzaj, wygląd, widoczność; źródło (kategoria, liczba pozycji, sortowanie produktów); adres przycisku; teksty
w językach (`texts[<język>][heading|body|link_label]`, domyślny otwarty) i wyróżniki paska (`items[<n>]`). Po błędzie
walidacji wartości wracają tylko do formularza, który go wysłał ($form). $section: ?Models\PageSection, $form,
$locales, $rows, $types, $styles, $sorts, $icons. --}}
@php($own = old('_form') === $form)
@php($id = 'section-' . $form)
@php($label = fn (string $field) => text_data('shop::' . \Simplysmart\Shop\Models\PageSection::class, $field))
@php($type = $own ? old('type') : $section?->type->value)
@php($category = $own ? old('category') : $section?->category?->token)
@php($sort = $own ? old('product_sort') : $section?->product_sort?->value)
@php($style = $own ? old('style') : ($section?->style->value ?? 'brand'))
<input type="hidden" name="_form" value="{{ $form }}">
<div class="pg-panel__fields pg-panel__fields--row">
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('type')])>
        <select class="pg-text-field__input" id="{{ $id }}-type" name="type" required aria-describedby="{{ $id }}-type-hint">
            @foreach ($types as $option)
                <option value="{{ $option->value }}" @selected($type === $option->value)>{{ $option->label() }}</option>
            @endforeach
        </select>
        <label class="pg-text-field__label" for="{{ $id }}-type">{{ $label('type') }}</label>
        <p class="pg-text-field__supporting" id="{{ $id }}-type-hint">{{ $section === null ? text('shop::admin.blocks.type_hint') : text('shop::enums.section_type_hint.' . $section->type->value) }}</p>
    </div>
    <div class="pg-text-field">
        <select class="pg-text-field__input" id="{{ $id }}-style" name="style" required>
            @foreach ($styles as $option)
                <option value="{{ $option->value }}" @selected($style === $option->value)>{{ $option->label() }}</option>
            @endforeach
        </select>
        <label class="pg-text-field__label" for="{{ $id }}-style">{{ $label('style') }}</label>
    </div>
</div>
<div class="pg-panel__checks">
    <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="is_active" value="1" @checked($own ? old('is_active') : ($section?->is_active ?? true))>{{ text('shop::admin.blocks.visible') }}</label>
</div>
<div class="pg-panel__fields pg-panel__fields--row">
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('category')])>
        <select class="pg-text-field__input" id="{{ $id }}-category" name="category">
            <option value="">{{ text('shop::admin.blocks.all_categories') }}</option>
            @foreach ($rows as $row)
                <option value="{{ $row->category->token }}" @selected($category === $row->category->token)>{{ $row->label() }}</option>
            @endforeach
        </select>
        <label class="pg-text-field__label" for="{{ $id }}-category">{{ $label('category_id') }}</label>
    </div>
    <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('item_limit')])>
        <input class="pg-text-field__input" id="{{ $id }}-limit" name="item_limit" type="number" min="1" max="{{ \Simplysmart\Shop\Models\PageSection::MAX_ITEM_LIMIT }}" value="{{ $own ? old('item_limit') : ($section?->item_limit ?? \Simplysmart\Shop\Models\PageSection::DEFAULT_ITEM_LIMIT) }}" placeholder=" ">
        <label class="pg-text-field__label" for="{{ $id }}-limit">{{ $label('item_limit') }}</label>
    </div>
    <div class="pg-text-field">
        <select class="pg-text-field__input" id="{{ $id }}-sort" name="product_sort">
            <option value="">{{ text('shop::admin.blocks.default_sort') }}</option>
            @foreach ($sorts as $option)
                <option value="{{ $option->value }}" @selected($sort === $option->value)>{{ $option->label() }}</option>
            @endforeach
        </select>
        <label class="pg-text-field__label" for="{{ $id }}-sort">{{ $label('product_sort') }}</label>
    </div>
</div>
<div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('link_url')])>
    <input class="pg-text-field__input" id="{{ $id }}-link" name="link_url" value="{{ $own ? old('link_url') : $section?->link_url }}" maxlength="{{ \Simplysmart\Shop\Models\PageSection::LINK_URL_MAX_LENGTH }}" autocomplete="off" placeholder=" " aria-describedby="{{ $id }}-link-hint">
    <label class="pg-text-field__label" for="{{ $id }}-link">{{ $label('link_url') }}</label>
    <p class="pg-text-field__supporting" id="{{ $id }}-link-hint">{{ text('shop::admin.blocks.link_hint') }}</p>
</div>
@foreach ($locales as $index => $locale)
    @php($value = fn (string $field) => $own ? old("texts.{$locale}.{$field}") : ($section?->content[$locale][$field] ?? null))
    @php($fieldId = "{$id}-{$locale}")
    <details class="pg-panel__entry-details" @if ($index === 0 || ($own && $errors->has("texts.{$locale}.*"))) open @endif>
        <summary class="pg-button pg-button--text">{{ text('shop::admin.blocks.texts', ['locale' => strtoupper($locale)]) }}</summary>
        <div class="pg-panel__fields">
            <div class="pg-panel__fields pg-panel__fields--row">
                <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has("texts.{$locale}.heading")])>
                    <input class="pg-text-field__input" id="{{ $fieldId }}-heading" name="texts[{{ $locale }}][heading]" value="{{ $value('heading') }}" maxlength="{{ \Simplysmart\Shop\Http\Requests\Admin\SectionRequest::HEADING_MAX_LENGTH }}" placeholder=" ">
                    <label class="pg-text-field__label" for="{{ $fieldId }}-heading">{{ text('shop::admin.blocks.fields.heading') }}</label>
                </div>
                <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has("texts.{$locale}.link_label")])>
                    <input class="pg-text-field__input" id="{{ $fieldId }}-link-label" name="texts[{{ $locale }}][link_label]" value="{{ $value('link_label') }}" maxlength="{{ \Simplysmart\Shop\Http\Requests\Admin\SectionRequest::LINK_LABEL_MAX_LENGTH }}" placeholder=" ">
                    <label class="pg-text-field__label" for="{{ $fieldId }}-link-label">{{ text('shop::admin.blocks.fields.link_label') }}</label>
                </div>
            </div>
            <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has("texts.{$locale}.body")])>
                <textarea class="pg-text-field__input" id="{{ $fieldId }}-body" name="texts[{{ $locale }}][body]" rows="4" placeholder=" " aria-describedby="{{ $fieldId }}-body-hint">{{ $value('body') }}</textarea>
                <label class="pg-text-field__label" for="{{ $fieldId }}-body">{{ text('shop::admin.blocks.fields.body') }}</label>
                <p class="pg-text-field__supporting" id="{{ $fieldId }}-body-hint">{{ text('shop::admin.blocks.body_hint') }}</p>
            </div>
        </div>
    </details>
@endforeach
<details class="pg-panel__entry-details" @if ($own && $errors->has('items.*')) open @endif>
    <summary class="pg-button pg-button--text">{{ text('shop::admin.blocks.items') }}</summary>
    <p class="pg-panel__muted">{{ text('shop::admin.blocks.items_hint') }}</p>
    @for ($slot = 0; $slot < \Simplysmart\Shop\Http\Requests\Admin\SectionRequest::ITEM_SLOTS; $slot++)
        @php($item = $section?->items[$slot] ?? null)
        @php($icon = $own ? old("items.{$slot}.icon") : ($item['icon'] ?? null))
        <fieldset class="pg-panel__fields pg-panel__fields--row">
            <legend class="pg-panel__muted">{{ text('shop::admin.blocks.item', ['number' => $slot + 1]) }}</legend>
            <div class="pg-text-field">
                <select class="pg-text-field__input" id="{{ $id }}-item-{{ $slot }}-icon" name="items[{{ $slot }}][icon]">
                    <option value="">—</option>
                    @foreach ($icons as $option)
                        <option value="{{ $option->value }}" @selected($icon === $option->value)>{{ $option->label() }}</option>
                    @endforeach
                </select>
                <label class="pg-text-field__label" for="{{ $id }}-item-{{ $slot }}-icon">{{ text('shop::admin.blocks.icon') }}</label>
            </div>
            @foreach ($locales as $locale)
                <div class="pg-text-field">
                    <input class="pg-text-field__input" id="{{ $id }}-item-{{ $slot }}-title-{{ $locale }}" name="items[{{ $slot }}][title][{{ $locale }}]" value="{{ $own ? old("items.{$slot}.title.{$locale}") : ($item['title'][$locale] ?? null) }}" maxlength="{{ \Simplysmart\Shop\Http\Requests\Admin\SectionRequest::ITEM_TEXT_MAX_LENGTH }}" placeholder=" ">
                    <label class="pg-text-field__label" for="{{ $id }}-item-{{ $slot }}-title-{{ $locale }}">{{ text('shop::admin.blocks.item_title') }} ({{ strtoupper($locale) }})</label>
                </div>
                <div class="pg-text-field">
                    <input class="pg-text-field__input" id="{{ $id }}-item-{{ $slot }}-text-{{ $locale }}" name="items[{{ $slot }}][text][{{ $locale }}]" value="{{ $own ? old("items.{$slot}.text.{$locale}") : ($item['text'][$locale] ?? null) }}" maxlength="{{ \Simplysmart\Shop\Http\Requests\Admin\SectionRequest::ITEM_TEXT_MAX_LENGTH }}" placeholder=" ">
                    <label class="pg-text-field__label" for="{{ $id }}-item-{{ $slot }}-text-{{ $locale }}">{{ text('shop::admin.blocks.item_text') }} ({{ strtoupper($locale) }})</label>
                </div>
            @endforeach
        </fieldset>
    @endfor
</details>
