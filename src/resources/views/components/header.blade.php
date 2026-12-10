{{-- Nagłówek witryny (demo2: components/header): przyklejony pasek ze znakiem sklepu, wyszukiwarką i linkiem konta
(zalogowany klient strefy `shop` — do konta, gość — do logowania), pod nim pasek kategorii z mega menu: kolumny to
podkategorie, w nich ich podkategorie. Mega menu otwiera najechanie albo fokus klawiatury (CSS, bez JavaScriptu).
Menu, wyszukiwarkę i koszyk daje View\Composers\StorefrontHeaderComposer tylko na działającej witrynie: $menu
(list<Storefront\MenuItem>), $searchUrl (?string), $search (?string), $cartUrl (?string), $cartCount (sztuki w koszyku). --}}
@php($menu ??= [])
@php($searchUrl ??= null)
@php($cartUrl ??= null)
@php($cartCount ??= 0)
<header class="sticky top-0 z-40 border-b border-line-100 bg-white/90 backdrop-blur">
    <div class="sh-wrap flex flex-wrap items-center justify-between gap-x-6 gap-y-3 py-[18px]">
        <x-shop::brand />
        @if ($searchUrl !== null)
            <form class="order-last flex w-full items-center gap-2.5 rounded-pill border-2 border-ink-900 bg-white px-4 py-2 md:order-none md:w-auto md:flex-1" method="GET" action="{{ $searchUrl }}" role="search">
                <x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Search" class="sh-icon text-lg text-ink-700" />
                <label class="sr-only" for="shop-search">{{ text('shop::storefront.search.label') }}</label>
                <input class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[15px] text-ink-900 outline-none focus:ring-0" id="shop-search" type="search" name="q" value="{{ $search ?? '' }}" maxlength="100" placeholder="{{ text('shop::storefront.search.placeholder') }}">
                <button class="rounded-pill bg-ink-900 px-[18px] py-[7px] text-[13px] font-bold text-white hover:bg-ink-700" type="submit">{{ text('shop::storefront.search.action') }}</button>
            </form>
        @endif
        <nav class="flex items-center gap-[18px]" aria-label="{{ text('shop::layout.header.nav') }}">
            @if (Auth::guard('shop')->check())
                <a class="flex items-center gap-1.5 text-sm font-semibold text-ink-700 hover:text-brand-600" href="{{ route('shop.dashboard') }}"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::User" class="sh-icon text-xl" />{{ text('shop::layout.header.account') }}</a>
            @else
                <a class="flex items-center gap-1.5 text-sm font-semibold text-ink-700 hover:text-brand-600" href="{{ route('shop.auth.login') }}"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::User" class="sh-icon text-xl" />{{ text('shop::layout.header.sign_in') }}</a>
            @endif
            @if ($cartUrl !== null)
                <a class="relative flex items-center gap-1.5 text-sm font-semibold text-ink-700 hover:text-brand-600" href="{{ $cartUrl }}">
                    <x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Cart" class="sh-icon text-xl" />{{ text('shop::layout.header.cart') }}
                    @if ($cartCount > 0)
                        <span class="rounded-pill bg-brand-600 px-2 py-0.5 text-xs font-bold text-white"><span class="sr-only">{{ text('shop::layout.header.cart_count') }} </span>{{ local_number($cartCount) }}</span>
                    @endif
                </a>
            @endif
        </nav>
    </div>
    @if ($menu !== [])
        <nav class="sh-wrap" aria-label="{{ text('shop::storefront.categories') }}">
            <ul class="-mx-3.5 flex gap-0.5 overflow-x-auto pb-1">
                @foreach ($menu as $item)
                    <li class="group shrink-0">
                        <a class="block rounded-t-lg border-b-2 border-transparent px-3.5 py-3 text-sm font-bold text-ink-700 transition hover:bg-brand-50 hover:text-brand-600 group-hover:border-ink-900 group-focus-within:border-ink-900" href="{{ $item->url }}">{{ $item->name }}</a>
                        @if ($item->children !== [])
                            <div class="invisible absolute inset-x-0 top-full z-10 border-t border-line-100 bg-white opacity-0 shadow-mega transition-opacity duration-150 group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100">
                                <div class="sh-wrap grid grid-cols-2 gap-7 py-7 md:grid-cols-4">
                                    @foreach ($item->children as $column)
                                        <div>
                                            <a class="mb-3 block text-xs font-extrabold uppercase tracking-wider text-ink-900 hover:text-brand-600" href="{{ $column->url }}">{{ $column->name }}</a>
                                            @foreach ($column->children as $link)
                                                <a class="block py-1.5 text-sm text-ink-500 hover:text-brand-600" href="{{ $link->url }}">{{ $link->name }}</a>
                                            @endforeach
                                        </div>
                                    @endforeach
                                    <div>
                                        <a class="flex items-center gap-1.5 text-sm font-bold text-brand-600" href="{{ $item->url }}">{{ text('shop::storefront.see_all', ['name' => $item->name]) }}<x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::ArrowRight" /></a>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>
    @endif
</header>
