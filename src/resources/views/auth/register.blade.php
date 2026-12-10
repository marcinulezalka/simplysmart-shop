{{-- Rejestracja klienta strefy `shop` (Http\Controllers\Account\RegistrationController): imię i nazwisko, e-mail
i zgoda na regulamin z polityką prywatności (odnośniki z Customers\LegalLinks, gdy są), pułapka na boty. Dalej kod
z e-maila i ustawienie PIN-u jak przy logowaniu. $zone, $termsUrl, $privacyUrl. --}}
@extends('shop::layouts.sign-in')

@section('title', text('shop::account.register.title'))
@section('intro', text('shop::account.register.intro'))
@section('error-fields', 'name,email,terms')

@section('panel')
    <form class="flex flex-col gap-5" method="POST" action="{{ route($zone->routeName('register.store')) }}">
        @csrf
        <x-polygon::honeypot />
        <x-shop::field id="name" name="name" :label="text('shop::account.register.name')" :value="old('name')" autocomplete="name" maxlength="160" required autofocus />
        <x-shop::field id="email" name="email" type="email" :label="text('shop::account.register.email')" :value="old('email')" autocomplete="email" maxlength="255" required />
        <div class="flex flex-col gap-1.5">
            <label class="flex cursor-pointer items-start gap-2.5 text-sm leading-relaxed text-ink-700">
                <input class="mt-0.5 h-[18px] w-[18px] shrink-0 rounded-[5px] border-2 border-line-200 text-brand-600 focus:ring-brand-600" type="checkbox" name="terms" value="1" required @checked(old('terms')) @error('terms') aria-invalid="true" aria-describedby="terms-error" @enderror>
                <span>
                    {{ text('shop::account.register.terms_before') }}
                    @if ($termsUrl !== null)<a class="font-semibold text-brand-600" href="{{ $termsUrl }}" target="_blank" rel="noopener">{{ text('shop::account.register.terms') }}</a>@else{{ text('shop::account.register.terms') }}@endif
                    {{ text('shop::account.register.terms_and') }}
                    @if ($privacyUrl !== null)<a class="font-semibold text-brand-600" href="{{ $privacyUrl }}" target="_blank" rel="noopener">{{ text('shop::account.register.privacy') }}</a>@else{{ text('shop::account.register.privacy') }}@endif.
                </span>
            </label>
            @error('terms')
                <p class="m-0 flex items-center gap-1.5 text-[13px] font-semibold text-danger-600" id="terms-error"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Error" />{{ $message }}</p>
            @enderror
        </div>
        <x-shop::button size="lg" :block="true" :icon="\Simplysmart\Shop\Enums\Icon::Mail">{{ text('shop::account.register.submit') }}</x-shop::button>
    </form>
    <p class="m-0 text-center text-sm text-ink-500">{{ text('shop::account.register.have_account') }} <a class="font-semibold text-brand-600" href="{{ route($zone->routeName('auth.login')) }}">{{ $zone->signInText('submit') }}</a></p>
@endsection
