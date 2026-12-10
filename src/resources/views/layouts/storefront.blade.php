{{-- Strona witryny i panelu klienta (demo2: components/layout, wariant `full`): nagłówek, treść i stopka. Sekcje: `title`,
`content`. --}}
@extends('shop::layouts.base')

@section('body')
    <div class="flex min-h-dvh flex-col">
        <x-shop::header />
        <main class="flex-1">
            @yield('content')
        </main>
        <x-shop::footer class="mt-16" />
    </div>
@endsection
