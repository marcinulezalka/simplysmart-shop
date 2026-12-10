{{-- Panel klienta strefy `shop` (demo2: pages/konto): nagłówek strony, menu konta z bieżącą pozycją (pulpit, profil,
zamówienia, adresy, bezpieczeństwo, wylogowanie) i treść z komunikatami. Sekcje: `title`, `lead`, `account` (treść), `error-fields`
(pola z błędem przy sobie, jak w components/messages). --}}
@extends('shop::layouts.storefront')

@php
    $accountNav = [
        ['route' => 'shop.dashboard', 'label' => text('shop::account.nav.dashboard'), 'icon' => \Simplysmart\Shop\Enums\Icon::Dashboard],
        ['route' => 'shop.profile.edit', 'label' => text('shop::account.nav.profile'), 'icon' => \Simplysmart\Shop\Enums\Icon::User],
        ['route' => 'shop.orders.*', 'href' => 'shop.orders.index', 'label' => text('shop::account.nav.orders'), 'icon' => \Simplysmart\Shop\Enums\Icon::Orders],
        ['route' => 'shop.addresses.index', 'label' => text('shop::account.nav.addresses'), 'icon' => \Simplysmart\Shop\Enums\Icon::Address],
        ['route' => 'shop.account.security', 'label' => text('shop::account.nav.security'), 'icon' => \Simplysmart\Shop\Enums\Icon::Lock],
    ];
@endphp

@section('content')
    <div class="sh-wrap grid items-start gap-9 py-10 md:grid-cols-[240px_1fr]">
        <nav class="flex flex-col gap-1 rounded-2xl border border-line-200 p-3" aria-label="{{ text('shop::account.nav.label') }}">
            @foreach ($accountNav as $item)
                @php($current = request()->routeIs($item['route']))
                <a @class([
                    'flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-semibold',
                    'bg-brand-50 text-brand-700' => $current,
                    'text-ink-700 hover:bg-surface-2 hover:text-ink-900' => ! $current,
                ]) href="{{ route($item['href'] ?? $item['route']) }}" @if ($current) aria-current="page" @endif>
                    <x-shop::icon :icon="$item['icon']" class="sh-icon text-lg" />{{ $item['label'] }}
                </a>
            @endforeach
            <form class="mt-2 border-t border-line-200 pt-2" method="POST" action="{{ route('shop.auth.logout') }}">
                @csrf
                <button class="flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-semibold text-ink-700 hover:bg-surface-2 hover:text-ink-900" type="submit">
                    <x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::SignOut" class="sh-icon text-lg" />{{ text('shop::layout.account.sign_out') }}
                </button>
            </form>
        </nav>
        <div class="flex min-w-0 flex-col gap-6">
            <div class="flex flex-col gap-1.5">
                <h1 class="m-0 text-[34px] font-extrabold tracking-tight">@yield('title')</h1>
                @hasSection('lead')
                    <p class="m-0 max-w-[60ch] text-[15px] text-ink-500">@yield('lead')</p>
                @endif
            </div>
            <x-shop::messages :fields="explode(',', str_replace(' ', '', $__env->yieldContent('error-fields')))" />
            @yield('account')
        </div>
    </div>
@endsection
