{{-- Okruszki witryny (demo2: kategoria, produkt): strona główna, kategorie od korzenia i bieżąca strona bez odnośnika.
Props: $trail (list<array{name: string, url: string}>), $current (nazwa bieżącej strony albo null — wtedy ostatnia
kategoria jest bieżąca). --}}
@props(['trail' => [], 'current' => null])
@php($items = [['name' => text('shop::storefront.home'), 'url' => route('shop.storefront.home')], ...$trail])
@php($last = $current === null ? array_pop($items) : null)
<nav {{ $attributes->class(['text-[13px] text-ink-400']) }} aria-label="{{ text('shop::storefront.breadcrumbs') }}">
    <ol class="flex flex-wrap items-center gap-2">
        @foreach ($items as $item)
            <li class="flex items-center gap-2"><a class="text-ink-400 hover:text-brand-600" href="{{ $item['url'] }}">{{ $item['name'] }}</a><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::ChevronRight" class="sh-icon text-[13px]" /></li>
        @endforeach
        <li><span class="font-semibold text-ink-700" aria-current="page">{{ $current ?? $last['name'] }}</span></li>
    </ol>
</nav>
