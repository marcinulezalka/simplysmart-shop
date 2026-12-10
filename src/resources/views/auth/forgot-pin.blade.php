@extends('shop::layouts.sign-in')

@section('title', $zone->signInText('forgot_pin.title'))
@section('error-fields', $codePending ? 'code' : 'email')

@section('panel')
    @if ($codePending)
        <form class="flex flex-col gap-5" method="POST" action="{{ route($zone->routeName('auth.forgot-pin.reset')) }}">
            @csrf
            <x-shop::field class="font-mono text-xl tracking-[0.3em]" id="code" name="code" :label="$zone->signInText('code')" inputmode="numeric" autocomplete="one-time-code" maxlength="{{ $codeLength }}" pattern="[0-9]*" required autofocus />
            <x-shop::button size="lg" :block="true">{{ $zone->signInText('forgot_pin.recovery.reset') }}</x-shop::button>
        </form>
    @else
        <form class="flex flex-col gap-5" method="POST" action="{{ route($zone->routeName('auth.forgot-pin.code')) }}">
            @csrf
            <x-shop::field id="email" name="email" type="email" :label="$zone->signInText('forgot_pin.recovery.email')" :value="old('email')" autocomplete="username" required autofocus />
            <x-shop::button size="lg" :block="true" :icon="\Simplysmart\Shop\Enums\Icon::Send">{{ $zone->signInText('forgot_pin.recovery.send') }}</x-shop::button>
        </form>
    @endif
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a class="text-sm font-semibold text-brand-600 hover:text-brand-700 cursor-pointer disabled:cursor-not-allowed disabled:text-ink-300" href="{{ route($zone->routeName('auth.login')) }}">{{ $zone->signInText('forgot_pin.back') }}</a>
        @if ($codePending)
            <form method="POST" action="{{ route($zone->routeName('auth.forgot-pin.cancel')) }}">
                @csrf
                @method('DELETE')
                <button class="text-sm font-semibold text-brand-600 hover:text-brand-700 cursor-pointer disabled:cursor-not-allowed disabled:text-ink-300" type="submit">{{ $zone->signInText('forgot_pin.recovery.other_address') }}</button>
            </form>
        @endif
    </div>
@endsection
