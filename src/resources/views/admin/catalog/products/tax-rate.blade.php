{{-- Wybór stawki VAT produktu (Catalog\TaxRateOptions). $taxRates, $id, $selected (id stawki), $own. --}}
<div @class(['pg-text-field', 'pg-text-field--invalid' => ($own ?? false) && $errors->has('tax_rate')])>
    <select class="pg-text-field__input" id="{{ $id }}-tax-rate" name="tax_rate" required>
        @foreach ($taxRates as $rate)
            <option value="{{ $rate->id }}" @selected((string) $selected === (string) $rate->id)>{{ $rate->translatedName() }}</option>
        @endforeach
    </select>
    <label class="pg-text-field__label" for="{{ $id }}-tax-rate">{{ text_data('shop::' . \Simplysmart\Shop\Models\Product::class, 'tax_rate_id') }}</label>
</div>
