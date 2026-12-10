{{-- Pola treści rekordu katalogu w językach sklepu (`content[<język>][…]`, Http\Requests\Admin\AdminFormRequest): w każdym
języku nazwa (w domyślnym wymagana), slug, opis, tytuł i opis SEO, a dla produktu krótki opis i opis w edytorze
polygonu (Markdown). Język domyślny otwarty, pozostałe zwinięte. $locales, $id (prefiks id pól), $own (formularz
wysłał błąd), $translations (język → tłumaczenie albo null), $product (bool). --}}
@foreach ($locales as $index => $locale)
    @php($translation = $translations[$locale] ?? null)
    @php($value = fn (string $field) => $own ? old("content.{$locale}.{$field}") : $translation?->getAttribute($field))
    @php($fieldId = "{$id}-{$locale}")
    <details class="pg-panel__entry-details" @if ($index === 0 || ($own && $errors->has("content.{$locale}.*"))) open @endif>
        <summary class="pg-button pg-button--text">{{ text('shop::admin.fields.content', ['locale' => strtoupper($locale)]) }}</summary>
        <div class="pg-panel__fields">
            <div class="pg-panel__fields pg-panel__fields--row">
                <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has("content.{$locale}.name")])>
                    <input class="pg-text-field__input" id="{{ $fieldId }}-name" name="content[{{ $locale }}][name]" value="{{ $value('name') }}" maxlength="255" placeholder=" " @if ($index === 0) required @endif>
                    <label class="pg-text-field__label" for="{{ $fieldId }}-name">{{ text('shop::admin.fields.name') }}</label>
                </div>
                <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has("content.{$locale}.slug")])>
                    <input class="pg-text-field__input" id="{{ $fieldId }}-slug" name="content[{{ $locale }}][slug]" value="{{ $value('slug') }}" maxlength="{{ \Simplysmart\Shop\Models\CatalogColumns::SLUG_MAX_LENGTH }}" placeholder=" " aria-describedby="{{ $fieldId }}-slug-hint">
                    <label class="pg-text-field__label" for="{{ $fieldId }}-slug">{{ text_data('shop::' . \Simplysmart\Shop\Models\ProductTranslation::class, 'slug') }}</label>
                    <p class="pg-text-field__supporting" id="{{ $fieldId }}-slug-hint">{{ text('shop::admin.fields.slug_hint') }}</p>
                </div>
            </div>
            @if ($product ?? false)
                <div class="pg-text-field">
                    <textarea class="pg-text-field__input" id="{{ $fieldId }}-short" name="content[{{ $locale }}][short_description]" rows="2" maxlength="{{ \Simplysmart\Shop\Models\ProductTranslation::SHORT_DESCRIPTION_MAX_LENGTH }}" placeholder=" ">{{ $value('short_description') }}</textarea>
                    <label class="pg-text-field__label" for="{{ $fieldId }}-short">{{ text_data('shop::' . \Simplysmart\Shop\Models\ProductTranslation::class, 'short_description') }}</label>
                </div>
                <x-polygon::rich-text :id="$fieldId . '-description'" :name="'content[' . $locale . '][description]'" :label="text_data('shop::' . \Simplysmart\Shop\Models\ProductTranslation::class, 'description')" :value="(string) $value('description')" />
            @else
                <div class="pg-text-field">
                    <textarea class="pg-text-field__input" id="{{ $fieldId }}-description" name="content[{{ $locale }}][description]" rows="3" placeholder=" ">{{ $value('description') }}</textarea>
                    <label class="pg-text-field__label" for="{{ $fieldId }}-description">{{ text_data('shop::' . \Simplysmart\Shop\Models\ProductTranslation::class, 'description') }}</label>
                </div>
            @endif
            <div class="pg-panel__fields pg-panel__fields--row">
                <div class="pg-text-field">
                    <input class="pg-text-field__input" id="{{ $fieldId }}-seo-title" name="content[{{ $locale }}][seo_title]" value="{{ $value('seo_title') }}" maxlength="{{ \Simplysmart\Shop\Models\CatalogColumns::SEO_TITLE_MAX_LENGTH }}" placeholder=" ">
                    <label class="pg-text-field__label" for="{{ $fieldId }}-seo-title">{{ text_data('shop::' . \Simplysmart\Shop\Models\ProductTranslation::class, 'seo_title') }}</label>
                </div>
                <div class="pg-text-field">
                    <input class="pg-text-field__input" id="{{ $fieldId }}-seo-description" name="content[{{ $locale }}][seo_description]" value="{{ $value('seo_description') }}" maxlength="{{ \Simplysmart\Shop\Models\CatalogColumns::SEO_DESCRIPTION_MAX_LENGTH }}" placeholder=" ">
                    <label class="pg-text-field__label" for="{{ $fieldId }}-seo-description">{{ text_data('shop::' . \Simplysmart\Shop\Models\ProductTranslation::class, 'seo_description') }}</label>
                </div>
            </div>
        </div>
    </details>
@endforeach
