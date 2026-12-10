{{-- Obszar logowania strefy `shop` (logowanie, kod, PIN, reset PIN-u, blokada ekranu; demo2: pages/konto, karta
logowania): karta na środku szarego tła ze znakiem sklepu, tytułem, wstępem, komunikatami i formularzem. Sekcje: `title`,
`intro`, `error-fields` (pola z błędem przy sobie, `email,code`), `panel`. --}}
@extends('shop::layouts.base')

@section('body')
    <main class="flex min-h-dvh flex-col items-center justify-center gap-8 bg-surface-2 px-4 py-12">
        <x-shop::brand />
        <div class="flex w-full max-w-[440px] flex-col gap-6 rounded-3xl bg-white p-8 shadow-lift sm:p-10">
            <div class="flex flex-col gap-2">
                <h1 class="m-0 text-[26px] font-extrabold tracking-tight">@yield('title')</h1>
                @hasSection('intro')
                    <p class="m-0 text-[15px] leading-relaxed text-ink-500">@yield('intro')</p>
                @endif
            </div>
            <x-shop::messages :fields="explode(',', str_replace(' ', '', $__env->yieldContent('error-fields')))" />
            @yield('panel')
        </div>
    </main>
@endsection
