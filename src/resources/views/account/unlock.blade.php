@extends('shop::layouts.sign-in')

@section('title', text('account.screen_lock.title'))
@section('error-fields', 'pin')

@section('panel')
    <form class="flex flex-col gap-5" method="POST" action="{{ route($zone->routeName('account.unlock.store')) }}">
        @csrf
        <x-shop::field id="pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]*" :label="text('account.screen_lock.pin')" autocomplete="current-password" maxlength="{{ $pinLength->max }}" required autofocus />
        <x-shop::button size="lg" :block="true" :icon="\Simplysmart\Shop\Enums\Icon::Lock">{{ text('account.screen_lock.submit') }}</x-shop::button>
    </form>
    <form method="POST" action="{{ route($zone->routeName('auth.logout')) }}">
        @csrf
        <button class="text-sm font-semibold text-brand-600 hover:text-brand-700 cursor-pointer disabled:cursor-not-allowed disabled:text-ink-300" type="submit">{{ text('account.screen_lock.sign_out') }}</button>
    </form>
@endsection
