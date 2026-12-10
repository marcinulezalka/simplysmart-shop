@extends('shop::layouts.sign-in')

@section('title', $zone->signInText('code_title'))
@section('intro', $zone->signInText('code_intro', ['email' => $email, 'length' => $codeLength, 'minutes' => $validForMinutes]))
@section('error-fields', 'code')

@section('panel')
    <form class="flex flex-col gap-5" method="POST" action="{{ route($zone->routeName('auth.code.store')) }}">
        @csrf
        <x-shop::field class="font-mono text-xl tracking-[0.3em]" id="code" name="code" :label="$zone->signInText('code')" inputmode="numeric" autocomplete="one-time-code" maxlength="{{ $codeLength }}" pattern="[0-9]*" required autofocus />
        @if ($rememberDeviceDays !== null)
            <label class="flex items-center gap-2.5 text-sm text-ink-700">
                <input class="h-4 w-4 accent-brand-600" type="checkbox" id="remember_device" name="remember_device" value="1" @checked(old('remember_device'))>
                {{ $zone->signInText('remember_device', ['days' => $rememberDeviceDays]) }}
            </label>
        @endif
        <x-shop::button size="lg" :block="true" :icon="\Simplysmart\Shop\Enums\Icon::SignIn">{{ $zone->signInText('continue') }}</x-shop::button>
    </form>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a class="text-sm font-semibold text-brand-600 hover:text-brand-700 cursor-pointer disabled:cursor-not-allowed disabled:text-ink-300" href="{{ route($zone->routeName('auth.login')) }}">{{ $zone->signInText('change_email') }}</a>
        <form method="POST" action="{{ route($zone->routeName('auth.code.resend')) }}">
            @csrf
            <button class="text-sm font-semibold text-brand-600 hover:text-brand-700 cursor-pointer disabled:cursor-not-allowed disabled:text-ink-300" type="submit" @disabled($resendIn > 0)>{{ $zone->signInText('resend') }}</button>
        </form>
    </div>
@endsection
