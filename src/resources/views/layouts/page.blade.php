{{-- Prosta strona z nagłówkiem h1 i opisem (etap 0: witryna, konto klienta, pulpit panelu). --}}
@extends('shop::layouts.base')

@section('body')
    <main class="sh-wrap flex min-h-dvh flex-col justify-center gap-4 py-16">
        <p class="m-0 text-sm font-semibold uppercase tracking-wide text-brand-600">@yield('eyebrow')</p>
        <h1 class="m-0 text-4xl font-extrabold tracking-tightest">@yield('title')</h1>
        <p class="m-0 max-w-xl text-lg text-ink-500">@yield('lead')</p>
    </main>
@endsection
