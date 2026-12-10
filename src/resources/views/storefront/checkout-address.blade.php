{{-- Pola adresu w zamówieniu (`<prefiks>[pole]`, błędy `<prefiks>.pole`): odbiorca, telefon, firma i NIP, ulica, kod
pocztowy, miasto, kraj. Wartości: po błędzie — z formularza, inaczej z adresu domyślnego klienta. $prefix (`shipping`
albo `billing`), $address (?Models\CustomerAddress), $name (domyślny odbiorca), $required, $countries, $defaultCountry. --}}
@php($label = fn (string $field) => text_data('shop::' . \Simplysmart\Shop\Models\CustomerAddress::class, $field))
@php($value = fn (string $field, ?string $default = null) => old($prefix . '.' . $field, $address?->getAttribute($field) ?? $default))
@php($country = old($prefix . '.country', $address?->country?->token ?? $defaultCountry?->token))
@php($id = 'checkout-' . $prefix)
@php($fields = [
    ['name', 'name', 160, $name],
    ['phone', 'tel', 32, null],
    ['company_name', 'organization', 255, null],
    ['tax_id', null, 20, null],
    ['street', 'street-address', 160, null],
    ['postal_code', 'postal-code', 12, null],
    ['city', 'address-level2', 100, null],
])
<div class="grid gap-4 sm:grid-cols-2">
    @foreach ($fields as [$field, $autocomplete, $max, $default])
        <x-shop::field :id="$id . '-' . $field" :name="$prefix . '[' . $field . ']'" :errorKey="$prefix . '.' . $field" :label="$label($field)" :value="$value($field, $default)" :type="$field === 'phone' ? 'tel' : 'text'" :autocomplete="$autocomplete === null ? 'off' : $prefix . ' ' . $autocomplete" :maxlength="$max" :required="$required && in_array($field, ['name', 'street', 'postal_code', 'city'], true)" />
    @endforeach
    <div class="flex flex-col gap-1.5">
        <label class="text-sm font-semibold text-ink-700" for="{{ $id }}-country">{{ $label('country_id') }}</label>
        <select class="sh-field" id="{{ $id }}-country" name="{{ $prefix }}[country]" @if ($required) required @endif>
            @foreach ($countries as $option)
                <option value="{{ $option->token }}" @selected($country === $option->token)>{{ $option->translatedName() }}</option>
            @endforeach
        </select>
        @error($prefix . '.country')
            <p class="m-0 text-[13px] font-semibold text-danger-600">{{ $message }}</p>
        @enderror
    </div>
</div>
