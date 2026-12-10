{{-- Nagłówek witryny (demo2: components/header): przyklejony pasek ze znakiem sklepu i linkiem konta (zalogowany klient
strefy `shop` — do konta, gość — do logowania). Wyszukiwarka i pasek kategorii z mega menu dochodzą z katalogiem
(etap 2), koszyk — w etapie 6. --}}
<header class="sticky top-0 z-40 border-b border-line-100 bg-white/90 backdrop-blur">
    <div class="sh-wrap flex items-center justify-between gap-6 py-[18px]">
        <x-shop::brand />
        <nav class="flex items-center gap-[18px]" aria-label="{{ text('shop::layout.header.nav') }}">
            @if (Auth::guard('shop')->check())
                <a class="flex items-center gap-1.5 text-sm font-semibold text-ink-700 hover:text-brand-600" href="{{ route('shop.dashboard') }}"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::User" class="sh-icon text-xl" />{{ text('shop::layout.header.account') }}</a>
            @else
                <a class="flex items-center gap-1.5 text-sm font-semibold text-ink-700 hover:text-brand-600" href="{{ route('shop.auth.login') }}"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::User" class="sh-icon text-xl" />{{ text('shop::layout.header.sign_in') }}</a>
            @endif
        </nav>
    </div>
</header>
