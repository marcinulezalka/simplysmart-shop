@extends('shop::layouts.sign-in')

@section('title', $zone->signInText('pin_setup_title'))
@section('intro', $zone->signInText('pin_setup_intro', ['min' => $pinLength->min, 'max' => $pinLength->max]))
@section('error-fields', 'pin,pin_confirmation')

@section('panel')
    <form class="flex flex-col gap-5" method="POST" action="{{ route($zone->routeName('auth.pin-setup.store')) }}">
        @csrf
        <x-shop::field id="pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]*" :label="$zone->signInText('pin')" autocomplete="new-password" maxlength="{{ $pinLength->max }}" required autofocus />
        <x-shop::field id="pin_confirmation" name="pin_confirmation" type="password" inputmode="numeric" pattern="[0-9]*" :label="$zone->signInText('pin_confirmation')" autocomplete="new-password" maxlength="{{ $pinLength->max }}" required />
        <x-shop::button size="lg" :block="true" :icon="\Simplysmart\Shop\Enums\Icon::Key">{{ $zone->signInText('pin_setup_submit') }}</x-shop::button>
    </form>
@endsection
