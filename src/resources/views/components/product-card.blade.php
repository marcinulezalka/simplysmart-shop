{{-- Karta produktu (demo2: components/product-card): zdjęcie 4:5 (bez zdjęcia — tło z ikoną), odznaka w rogu (promocja,
nowość), nazwa, opis pod nią i cena z ceną przekreśloną. Ceny przychodzą sformatowane (`local_money()` w katalogu,
etap 2). Props: $name, $href, $price, $oldPrice, $badge, $meta, $image (URL), $imageAlt (domyślnie nazwa). --}}
@props(['name', 'href', 'price', 'oldPrice' => null, 'badge' => null, 'meta' => null, 'image' => null, 'imageAlt' => null])
<a {{ $attributes->class(['group block overflow-hidden rounded-2xl border border-line-200 bg-white text-ink-900 transition hover:-translate-y-0.5 hover:text-ink-900 hover:shadow-lift']) }} href="{{ $href }}">
    <div class="relative flex aspect-[4/5] items-center justify-center bg-gradient-to-br from-surface-2 to-brand-50">
        @if ($image !== null)
            <img class="h-full w-full object-cover" src="{{ $image }}" alt="{{ $imageAlt ?? $name }}" loading="lazy">
        @else
            <x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Photo" class="sh-icon text-4xl text-ink-300" />
            <span class="sr-only">{{ text('shop::layout.product.no_photo') }}</span>
        @endif
        @if ($badge !== null)
            <x-shop::badge class="absolute left-3 top-3" tone="accent" :solid="true">{{ $badge }}</x-shop::badge>
        @endif
    </div>
    <div class="p-4">
        <div class="line-clamp-1 text-sm font-semibold">{{ $name }}</div>
        @if ($meta !== null)
            <div class="mt-0.5 text-xs text-ink-400">{{ $meta }}</div>
        @endif
        <div class="mt-2 flex items-baseline gap-2 font-mono">
            <span class="text-lg font-extrabold">{{ $price }}</span>
            @if ($oldPrice !== null)
                <del class="text-sm text-ink-400"><span class="sr-only">{{ text('shop::layout.product.old_price') }}</span>{{ $oldPrice }}</del>
            @endif
        </div>
    </div>
</a>
