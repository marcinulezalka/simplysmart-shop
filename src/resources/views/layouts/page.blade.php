{{-- Prosta strona witryny z nadtytułem, nagłówkiem h1, opisem i opcjonalną treścią pod nimi (strona startowa do etapu 4,
konto klienta do etapu 5). Sekcje: `eyebrow`, `title`, `lead`, `actions`. --}}
@extends('shop::layouts.storefront')

@section('content')
    <section class="sh-wrap flex flex-col gap-4 py-20">
        <p class="m-0 text-sm font-semibold uppercase tracking-wide text-brand-600">@yield('eyebrow')</p>
        <h1 class="m-0 text-4xl font-extrabold tracking-tightest">@yield('title')</h1>
        <p class="m-0 max-w-xl text-lg text-ink-500">@yield('lead')</p>
        @hasSection('actions')
            <div class="mt-4 flex flex-wrap gap-3">@yield('actions')</div>
        @endif
    </section>
@endsection
