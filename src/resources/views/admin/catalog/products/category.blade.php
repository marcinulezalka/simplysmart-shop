{{-- Wybór kategorii głównej produktu (drzewo z wcięciem). $rows: list<Queries\CategoryRow>, $id, $selected (token), $own. --}}
<div @class(['pg-text-field', 'pg-text-field--invalid' => ($own ?? false) && $errors->has('category')])>
    <select class="pg-text-field__input" id="{{ $id }}-category" name="category">
        <option value="">{{ text('shop::admin.products.no_category') }}</option>
        @foreach ($rows as $row)
            <option value="{{ $row->category->token }}" @selected($selected === $row->category->token)>{{ $row->label() }}</option>
        @endforeach
    </select>
    <label class="pg-text-field__label" for="{{ $id }}-category">{{ text_data('shop::' . \Simplysmart\Shop\Models\Product::class, 'category_id') }}</label>
</div>
