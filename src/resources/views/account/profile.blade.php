{{-- Profil klienta (Http\Controllers\Account\ProfileController): imię i nazwisko, telefon; e-mail (login) tylko do
odczytu. $account (Models\ShopAccount). --}}
@extends('shop::layouts.account')

@section('title', text('shop::account.nav.profile'))
@section('lead', text('shop::account.profile.lead'))
@section('error-fields', 'name,phone')

@section('account')
    <form class="flex max-w-[480px] flex-col gap-5" method="POST" action="{{ route('shop.profile.update') }}">
        @csrf
        @method('PUT')
        <x-shop::field id="profile-name" name="name" :label="text_data('shop::' . \Simplysmart\Shop\Models\ShopAccount::class, 'name')" :value="old('name', $account->name)" autocomplete="name" maxlength="160" required />
        <x-shop::field id="profile-phone" name="phone" type="tel" :label="text_data('shop::' . \Simplysmart\Shop\Models\ShopAccount::class, 'phone')" :value="old('phone', $account->phone)" autocomplete="tel" maxlength="32" />
        <div class="flex flex-col gap-1.5">
            <span class="text-sm font-semibold text-ink-700">{{ text_data('shop::' . \Simplysmart\Shop\Models\ShopAccount::class, 'email') }}</span>
            <span class="text-[15px] text-ink-900">{{ $account->email }}</span>
            <span class="text-[13px] text-ink-400">{{ text('shop::account.profile.email_hint') }}</span>
        </div>
        <div><x-shop::button>{{ text('shop::account.save') }}</x-shop::button></div>
    </form>
@endsection
