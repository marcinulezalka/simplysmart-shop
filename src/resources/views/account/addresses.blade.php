{{-- Książka adresów klienta (Http\Controllers\Account\AddressController): adresy z oznaczeniem domyślnego do dostawy
i do faktury, zmiana w rozwijanym formularzu, usunięcie i dodanie nowego (do $limit adresów). $addresses
(Collection<Models\CustomerAddress> z `country`), $countries, $defaultCountry, $limit. --}}
@extends('shop::layouts.account')

@section('title', text('shop::account.nav.addresses'))
@section('lead', text('shop::account.addresses.lead'))
@section('error-fields', 'name,phone,company_name,tax_id,street,postal_code,city,country')

@section('account')
    @if ($addresses->isEmpty())
        <p class="m-0 rounded-2xl bg-surface-2 p-6 text-sm text-ink-500">{{ text('shop::account.addresses.empty') }}</p>
    @else
        <ul class="grid gap-5 lg:grid-cols-2">
            @foreach ($addresses as $address)
                <li class="flex flex-col gap-4 rounded-2xl border border-line-200 p-6">
                    <div class="flex flex-wrap gap-2">
                        @if ($address->is_shipping_default)
                            <x-shop::badge tone="brand">{{ text('shop::account.addresses.default_shipping') }}</x-shop::badge>
                        @endif
                        @if ($address->is_billing_default)
                            <x-shop::badge tone="neutral">{{ text('shop::account.addresses.default_billing') }}</x-shop::badge>
                        @endif
                    </div>
                    @include('shop::account.address-card', ['address' => $address])
                    <details class="group" @if (old('_form') === $address->token) open @endif>
                        <summary class="flex cursor-pointer items-center gap-1.5 text-sm font-bold text-brand-600"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Edit" />{{ text('shop::account.addresses.edit') }}</summary>
                        <form class="mt-4 flex flex-col gap-4" method="POST" action="{{ route('shop.addresses.update', ['address' => $address->token]) }}">
                            @csrf
                            @method('PUT')
                            @include('shop::account.address-fields', ['address' => $address, 'form' => $address->token])
                            <div><x-shop::button size="sm">{{ text('shop::account.save') }}</x-shop::button></div>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('shop.addresses.destroy', ['address' => $address->token]) }}">
                        @csrf
                        @method('DELETE')
                        <button class="flex cursor-pointer items-center gap-1.5 text-sm font-bold text-danger-600" type="submit"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Delete" />{{ text('shop::account.addresses.delete') }}</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($addresses->count() < $limit && $countries->isNotEmpty())
        <form class="flex flex-col gap-4 rounded-2xl border border-line-200 p-6" method="POST" action="{{ route('shop.addresses.store') }}" aria-labelledby="address-new-title">
            @csrf
            <h2 class="m-0 flex items-center gap-2 text-lg font-extrabold" id="address-new-title"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Add" />{{ text('shop::account.addresses.create') }}</h2>
            @include('shop::account.address-fields', ['address' => null, 'form' => 'new'])
            <div><x-shop::button>{{ text('shop::account.addresses.add') }}</x-shop::button></div>
        </form>
    @endif
@endsection
