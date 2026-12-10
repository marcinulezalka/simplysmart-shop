{{-- Adres zamówienia jako blok tekstu: odbiorca, firma z NIP-em, ulica, kod i miasto, kraj, telefon.
$address (Orders\OrderAddress). --}}
<address class="not-italic text-sm leading-relaxed text-ink-700">
    <span class="block font-bold text-ink-900">{{ $address->name }}</span>
    @if ($address->companyName !== null)
        <span class="block">{{ $address->companyName }}</span>
        <span class="block">{{ text('shop::account.addresses.tax_id_short') }} {{ $address->taxId }}</span>
    @endif
    <span class="block">{{ $address->street }}</span>
    <span class="block">{{ $address->postalCode }} {{ $address->city }}</span>
    <span class="block">{{ $address->countryName }}</span>
    @if ($address->phone !== null)
        <span class="block">{{ $address->phone }}</span>
    @endif
</address>
