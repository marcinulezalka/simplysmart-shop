@extends('shop::layouts.sign-in')

@section('title', $zone->signInText('title'))
@section('intro', text('shop::auth.login_intro'))
@section('error-fields', 'email')

@section('panel')
    <form class="flex flex-col gap-5" method="POST" action="{{ route($zone->routeName('auth.login.store')) }}">
        @csrf
        <x-polygon::honeypot />
        <x-shop::field id="email" name="email" type="email" :label="$zone->signInText('email')" :value="old('email')" autocomplete="username" required autofocus />
        <x-shop::button size="lg" :block="true" :icon="\Simplysmart\Shop\Enums\Icon::Mail">{{ $zone->signInText('submit') }}</x-shop::button>
    </form>
    @if (Route::has($zone->routeName('register')))
        <p class="m-0 text-center text-sm text-ink-500">{{ text('shop::account.register.no_account') }} <a class="font-semibold text-brand-600" href="{{ route($zone->routeName('register')) }}">{{ text('shop::account.register.link') }}</a></p>
    @endif
@endsection
