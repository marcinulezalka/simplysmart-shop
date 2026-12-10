{{-- Bezpieczeństwo konta klienta (ekran ZoneView::Security polygonu, Http\Controllers\Account\SecurityController
polygonu) w wyglądzie sklepu: zmiana PIN-u kodem z e-maila (albo ustawienie, gdy konto nie ma PIN-u), reset PIN-u,
zapasowy e-mail z potwierdzeniem kodem i wylogowanie ze wszystkich urządzeń. Zaufanych urządzeń strefa `shop` nie ma
(każde logowanie: kod z e-maila i PIN), ale lista pokaże się, gdyby je włączono. Dane jak w widoku polygonu: $zone,
$account, $pinLength, $currentPinLength, $codeLength, $recoveryEmail, $pendingRecoveryEmail, $devices, $currentSelector. --}}
@extends('shop::layouts.account')

@section('title', text('account.security_title'))
@section('lead', text('shop::account.security.lead'))
@section('error-fields', 'current_pin,code,pin,pin_confirmation,reset_pin,email')

@section('account')
    <section class="flex flex-col gap-4 rounded-2xl border border-line-200 p-6" aria-labelledby="security-pin">
        <h2 class="m-0 flex items-center gap-2 text-lg font-extrabold" id="security-pin"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Key" />{{ text('account.pin_title') }}</h2>
        @if ($account->hasPin())
            <p class="m-0 text-sm text-ink-500">{{ text('account.pin_intro', ['min' => $pinLength->min, 'max' => $pinLength->max]) }}</p>
            <form class="flex max-w-[480px] flex-col gap-4" method="POST" action="{{ route($zone->routeName('account.pin.code')) }}">
                @csrf
                <x-shop::field id="pin_code_current_pin" name="current_pin" :label="text('account.current_pin')" type="password" inputmode="numeric" pattern="[0-9]*" autocomplete="current-password" maxlength="{{ $currentPinLength->max }}" required />
                <div><x-shop::button variant="secondary" size="sm" :icon="\Simplysmart\Shop\Enums\Icon::Mail">{{ text('account.send_code') }}</x-shop::button></div>
            </form>
            <form class="flex max-w-[480px] flex-col gap-4 border-t border-line-200 pt-4" method="POST" action="{{ route($zone->routeName('account.pin.update')) }}">
                @csrf
                @method('PUT')
                <x-shop::field id="pin_update_current_pin" name="current_pin" :label="text('account.current_pin')" type="password" inputmode="numeric" pattern="[0-9]*" autocomplete="current-password" maxlength="{{ $currentPinLength->max }}" required />
                <x-shop::field id="pin_update_code" name="code" :label="$zone->signInText('code')" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" maxlength="{{ $codeLength }}" required />
                <x-shop::field id="pin_update_pin" name="pin" :label="text('account.new_pin')" type="password" inputmode="numeric" pattern="[0-9]*" autocomplete="new-password" maxlength="{{ $pinLength->max }}" required />
                <x-shop::field id="pin_update_pin_confirmation" name="pin_confirmation" :label="$zone->signInText('pin_confirmation')" type="password" inputmode="numeric" pattern="[0-9]*" autocomplete="new-password" maxlength="{{ $pinLength->max }}" required />
                <div><x-shop::button size="sm">{{ text('account.pin_title') }}</x-shop::button></div>
            </form>
        @else
            <form class="flex max-w-[480px] flex-col gap-4" method="POST" action="{{ route($zone->routeName('account.pin.define')) }}">
                @csrf
                <x-shop::field id="pin_define_pin" name="pin" :label="text('account.new_pin')" type="password" inputmode="numeric" pattern="[0-9]*" autocomplete="new-password" maxlength="{{ $pinLength->max }}" required autofocus />
                <x-shop::field id="pin_define_pin_confirmation" name="pin_confirmation" :label="$zone->signInText('pin_confirmation')" type="password" inputmode="numeric" pattern="[0-9]*" autocomplete="new-password" maxlength="{{ $pinLength->max }}" required />
                <div><x-shop::button size="sm">{{ text('account.pin_title') }}</x-shop::button></div>
            </form>
        @endif
    </section>

    @if ($account->hasPin())
        <section class="flex flex-col gap-4 rounded-2xl border border-line-200 p-6" aria-labelledby="security-reset">
            <h2 class="m-0 text-lg font-extrabold" id="security-reset">{{ text('account.pin_reset_title') }}</h2>
            <p class="m-0 text-sm text-ink-500">{{ text('account.pin_reset_intro') }}</p>
            <form class="flex max-w-[480px] flex-col gap-4" method="POST" action="{{ route($zone->routeName('account.pin.reset')) }}">
                @csrf
                @method('DELETE')
                <x-shop::field id="pin_reset" name="reset_pin" :label="text('account.current_pin')" type="password" inputmode="numeric" pattern="[0-9]*" autocomplete="current-password" maxlength="{{ $currentPinLength->max }}" required />
                <div><x-shop::button variant="secondary" size="sm">{{ text('account.pin_reset_confirm') }}</x-shop::button></div>
            </form>
        </section>
    @endif

    <section class="flex flex-col gap-4 rounded-2xl border border-line-200 p-6" aria-labelledby="security-recovery">
        <h2 class="m-0 flex items-center gap-2 text-lg font-extrabold" id="security-recovery"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Mail" />{{ text('account.recovery.title') }}</h2>
        @if ($recoveryEmail !== null)
            <p class="m-0 text-sm text-ink-700">{{ text('account.recovery.current') }}: <strong>{{ $recoveryEmail }}</strong></p>
            <form method="POST" action="{{ route($zone->routeName('account.recovery-email.destroy')) }}">
                @csrf
                @method('DELETE')
                <button class="cursor-pointer text-sm font-bold text-danger-600" type="submit">{{ text('account.recovery.remove') }}</button>
            </form>
        @else
            <p class="m-0 text-sm text-ink-500">{{ text('account.recovery.none') }}</p>
        @endif

        @if ($pendingRecoveryEmail !== null)
            <p class="m-0 text-sm text-ink-700">{{ text('account.recovery.code_hint', ['email' => $pendingRecoveryEmail]) }}</p>
            <form class="flex max-w-[480px] flex-col gap-4" method="POST" action="{{ route($zone->routeName('account.recovery-email.update')) }}">
                @csrf
                @method('PUT')
                <x-shop::field id="recovery_code" name="code" :label="$zone->signInText('code')" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" maxlength="{{ $codeLength }}" required />
                <div><x-shop::button size="sm">{{ text('account.recovery.confirm') }}</x-shop::button></div>
            </form>
        @else
            <form class="flex max-w-[480px] flex-col gap-4" method="POST" action="{{ route($zone->routeName('account.recovery-email.code')) }}">
                @csrf
                <x-shop::field id="recovery_email" name="email" type="email" :label="text('account.recovery.new_email')" autocomplete="email" required />
                <div><x-shop::button variant="secondary" size="sm" :icon="\Simplysmart\Shop\Enums\Icon::Mail">{{ text('account.send_code') }}</x-shop::button></div>
            </form>
        @endif
    </section>

    @if ($devices !== null)
        <section class="flex flex-col gap-4 rounded-2xl border border-line-200 p-6" aria-labelledby="security-devices">
            <h2 class="m-0 flex items-center gap-2 text-lg font-extrabold" id="security-devices"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Device" />{{ text('account.devices_title') }}</h2>
            @if ($devices === [])
                <p class="m-0 text-sm text-ink-500">{{ text('account.devices_empty') }}</p>
            @else
                <ul class="flex flex-col gap-3">
                    @foreach ($devices as $device)
                        <li class="flex flex-wrap items-center justify-between gap-3 text-sm text-ink-700">
                            <span>
                                <strong class="text-ink-900">{{ $device->name }}</strong>
                                @if ($device->selector === $currentSelector) — {{ text('account.this_device') }}@endif
                                @if ($device->lastUsedAt !== null) — {{ text('account.device_last_used') }}: {{ local_date($device->lastUsedAt) }}@endif
                                — {{ text('account.device_expires') }}: {{ local_date($device->expiresAt) }}
                            </span>
                            <form method="POST" action="{{ route($zone->routeName('account.devices.revoke'), $device->id) }}">
                                @csrf
                                @method('DELETE')
                                <button class="cursor-pointer font-bold text-danger-600" type="submit">{{ text('account.device_revoke') }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
                <form method="POST" action="{{ route($zone->routeName('account.devices.revoke-all')) }}">
                    @csrf
                    @method('DELETE')
                    <button class="cursor-pointer text-sm font-bold text-danger-600" type="submit">{{ text('account.devices_revoke_all') }}</button>
                </form>
            @endif
        </section>
    @endif

    <form method="POST" action="{{ route($zone->routeName('account.security.sign-out-everywhere')) }}">
        @csrf
        @method('DELETE')
        <x-shop::button variant="secondary" :icon="\Simplysmart\Shop\Enums\Icon::SignOut">{{ text('account.sign_out_everywhere') }}</x-shop::button>
    </form>
@endsection
