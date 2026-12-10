@extends('shop::layouts.sign-in')

@section('title', $zone->signInText('pin_title'))
@section('error-fields', 'pin')

@section('panel')
    <form class="flex flex-col gap-5" method="POST" action="{{ route($zone->routeName('auth.pin.store')) }}">
        @csrf
        <x-shop::field id="pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]*" :label="$zone->signInText('pin')" autocomplete="current-password" maxlength="{{ $pinLength->max }}" required autofocus />
        <x-shop::button size="lg" :block="true" :icon="\Simplysmart\Shop\Enums\Icon::SignIn">{{ $zone->signInText('pin_submit') }}</x-shop::button>
    </form>
    <a class="text-sm font-semibold text-brand-600 hover:text-brand-700 cursor-pointer disabled:cursor-not-allowed disabled:text-ink-300" href="{{ route($zone->routeName('auth.forgot-pin')) }}">{{ $zone->signInText('forgot_pin_link') }}</a>
@endsection
