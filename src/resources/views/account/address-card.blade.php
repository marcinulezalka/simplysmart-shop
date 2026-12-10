{{-- Adres jako blok tekstu (pulpit, książka adresów): odbiorca, firma z NIP-em, ulica, kod i miasto, kraj, telefon.
$address: Models\CustomerAddress (z `country`). --}}
<address class="not-italic text-sm leading-relaxed text-ink-700">
    <span class="block font-bold text-ink-900">{{ $address->name }}</span>
    @if ($address->company_name !== null)
        <span class="block">{{ $address->company_name }}</span>
        <span class="block">{{ text('shop::account.addresses.tax_id_short') }} {{ $address->tax_id }}</span>
    @endif
    <span class="block">{{ $address->street }}</span>
    <span class="block">{{ $address->postal_code }} {{ $address->city }}</span>
    @if ($address->country !== null)
        <span class="block">{{ $address->country->translatedName() }}</span>
    @endif
    @if ($address->phone !== null)
        <span class="block">{{ $address->phone }}</span>
    @endif
</address>
