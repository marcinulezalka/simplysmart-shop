{{-- Pola adresu (dodanie i zmiana): odbiorca, telefon, firma i NIP, ulica, kod pocztowy, miasto, kraj, znaczniki adresu
domyślnego. Po błędzie walidacji wartości i błędy wracają tylko do formularza, który go wysłał ($form — `new` albo token
adresu). $address: ?Models\CustomerAddress, $countries, $defaultCountry, $form. --}}
@php($own = old('_form') === $form)
@php($id = 'address-' . $form)
@php($label = fn (string $field) => text_data('shop::' . \Simplysmart\Shop\Models\CustomerAddress::class, $field))
@php($value = fn (string $field) => $own ? old($field) : $address?->getAttribute($field))
@php($country = $own ? old('country') : ($address?->country?->token ?? $defaultCountry?->token))
@php($fieldErrors = $own ? $errors : new \Illuminate\Support\ViewErrorBag())
<input type="hidden" name="_form" value="{{ $form }}">
<div class="grid gap-4 sm:grid-cols-2">
    <x-shop::field :id="$id . '-name'" name="name" :label="$label('name')" :value="$value('name')" :errors="$fieldErrors" autocomplete="name" maxlength="160" required />
    <x-shop::field :id="$id . '-phone'" name="phone" type="tel" :label="$label('phone')" :value="$value('phone')" :errors="$fieldErrors" autocomplete="tel" maxlength="32" />
    <x-shop::field :id="$id . '-company'" name="company_name" :label="$label('company_name')" :value="$value('company_name')" :errors="$fieldErrors" autocomplete="organization" maxlength="255" />
    <x-shop::field :id="$id . '-tax-id'" name="tax_id" :label="$label('tax_id')" :value="$value('tax_id')" :errors="$fieldErrors" maxlength="20" />
    <x-shop::field :id="$id . '-street'" name="street" :label="$label('street')" :value="$value('street')" :errors="$fieldErrors" autocomplete="street-address" maxlength="160" required />
    <x-shop::field :id="$id . '-postal'" name="postal_code" :label="$label('postal_code')" :value="$value('postal_code')" :errors="$fieldErrors" autocomplete="postal-code" maxlength="12" required />
    <x-shop::field :id="$id . '-city'" name="city" :label="$label('city')" :value="$value('city')" :errors="$fieldErrors" autocomplete="address-level2" maxlength="100" required />
    <div class="flex flex-col gap-1.5">
        <label class="text-sm font-semibold text-ink-700" for="{{ $id }}-country">{{ $label('country_id') }}</label>
        <select class="sh-field" id="{{ $id }}-country" name="country" required>
            @foreach ($countries as $option)
                <option value="{{ $option->token }}" @selected($country === $option->token)>{{ $option->translatedName() }}</option>
            @endforeach
        </select>
    </div>
</div>
<p class="m-0 text-[13px] text-ink-400">{{ text('shop::account.addresses.company_hint') }}</p>
<div class="flex flex-wrap gap-5">
    @foreach (['is_shipping_default' => 'default_shipping', 'is_billing_default' => 'default_billing'] as $flag => $key)
        <label class="flex cursor-pointer items-center gap-2.5 text-sm text-ink-700">
            <input class="h-[18px] w-[18px] rounded-[5px] border-2 border-line-200 text-brand-600 focus:ring-brand-600" type="checkbox" name="{{ $flag }}" value="1" @checked($own ? old($flag) : ($address?->getAttribute($flag) ?? false))>{{ text('shop::account.addresses.' . $key) }}
        </label>
    @endforeach
</div>
