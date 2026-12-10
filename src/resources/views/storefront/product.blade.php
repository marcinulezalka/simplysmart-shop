{{-- Strona produktu (Http\Controllers\Storefront\CatalogController::product; demo2: pages/product, układ klasyczny):
okruszki, galeria (zdjęcia całego produktu i wybranego wariantu, srcset WebP), nazwa, kod, cena z ceną przed obniżką
i najniższą ceną z 30 dni (Omnibus), wybór wariantu odnośnikami (Storefront\VariantOptions — bez JavaScriptu), krótki
opis, dodanie do koszyka (ilość; wariant niedostępny — przycisk wyłączony), opis (Markdown jako bezpieczny HTML —
View\RichText polygonu) i cechy. $product,
$translation, $variant, $axes, $availability (available, backorder, unavailable), $lowestPrice, $badge, $gallery, $features, $description, $trail, $canonical, $locale. --}}
@extends('shop::layouts.storefront')

@php($money = \Simplysmart\Shop\Support\Money::class)

@section('title', $translation->seo_title ?? $translation->name)

@push('head')
    @if ($translation->seo_description !== null)
        <meta name="description" content="{{ $translation->seo_description }}">
    @endif
    <link rel="canonical" href="{{ $canonical }}">
@endpush

@section('content')
    <div class="sh-wrap pt-[22px]">
        <x-shop::breadcrumbs :trail="$trail" :current="$translation->name" />
    </div>

    <div class="sh-wrap grid items-start gap-12 pb-16 pt-6 md:grid-cols-2">
        <section aria-label="{{ text('shop::storefront.product.gallery') }}">
            @if ($gallery === [])
                <div class="relative flex aspect-[4/5] items-center justify-center rounded-[18px] bg-gradient-to-br from-surface-2 to-brand-50">
                    <x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Photo" class="sh-icon text-5xl text-ink-300" />
                    <span class="sr-only">{{ text('shop::layout.product.no_photo') }}</span>
                </div>
            @else
                <ul class="flex flex-col gap-4">
                    @foreach ($gallery as $index => $image)
                        <li class="relative overflow-hidden rounded-[18px] bg-surface-2">
                            <img class="h-auto w-full" src="{{ $image['src'] }}" srcset="{{ $image['srcset'] }}" sizes="(min-width: 768px) 50vw, 100vw" alt="{{ $image['alt'] }}" width="{{ $image['width'] }}" height="{{ $image['height'] }}" @if ($index > 0) loading="lazy" @endif>
                            @if ($index === 0 && $badge !== null)
                                <x-shop::badge class="absolute left-4 top-4" tone="accent" :solid="true">{{ $badge }}</x-shop::badge>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <div class="md:sticky md:top-[150px]">
            <h1 class="mb-1.5 text-[32px] font-extrabold leading-tight tracking-tight">{{ $translation->name }}</h1>
            <p class="font-mono text-sm text-ink-400">{{ text('shop::storefront.product.sku', ['sku' => $variant->sku]) }}</p>

            <div class="mt-5 flex flex-wrap items-baseline gap-3">
                <span class="font-mono text-[34px] font-extrabold text-ink-900">{{ $money::display($variant->price) }}</span>
                @if ($variant->compare_at_price !== null)
                    <del class="font-mono text-lg text-ink-400"><span class="sr-only">{{ text('shop::layout.product.old_price') }}</span>{{ $money::display($variant->compare_at_price) }}</del>
                    <x-shop::badge tone="accent">{{ text('shop::storefront.product.save', ['amount' => $money::display($variant->compare_at_price - $variant->price)]) }}</x-shop::badge>
                @endif
            </div>
            @if ($lowestPrice !== null)
                <p class="mt-2.5 flex items-center gap-1.5 text-[13px] text-ink-400"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Info" class="sh-icon text-[15px]" />{{ text('shop::storefront.product.lowest_price', ['price' => $money::display($lowestPrice)]) }}</p>
            @endif

            <p @class([
                'mt-4 flex items-center gap-1.5 text-sm font-semibold',
                'text-brand-600' => $availability === 'available',
                'text-ink-500' => $availability === 'backorder',
                'text-accent-600' => $availability === 'unavailable',
            ])><x-shop::icon :icon="$availability === 'unavailable' ? \Simplysmart\Shop\Enums\Icon::Error : \Simplysmart\Shop\Enums\Icon::Success" />{{ text('shop::storefront.availability.' . $availability) }}</p>

            @if ($translation->short_description !== null)
                <p class="mt-5 text-[15px] text-ink-500">{{ $translation->short_description }}</p>
            @endif

            @foreach ($axes as $axis)
                <fieldset class="mt-6">
                    <legend class="mb-2.5 text-[13px] font-extrabold uppercase tracking-wider">{{ $axis->name }}</legend>
                    <ul class="flex flex-wrap gap-2.5">
                        @foreach ($axis->options as $option)
                            <li>
                                <a @class([
                                    'flex min-w-[48px] items-center justify-center gap-2 rounded-[10px] border-[1.5px] px-3 py-3 text-sm font-bold',
                                    'border-ink-900 bg-ink-900 text-white hover:text-white' => $option->selected,
                                    'border-line-200 bg-white text-ink-700 hover:border-ink-900' => ! $option->selected,
                                    'line-through decoration-ink-300' => ! $option->available,
                                ]) href="{{ $option->url }}" @if ($option->selected) aria-current="true" @endif>
                                    @if ($option->color !== null)
                                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="10" r="9" fill="{{ $option->color }}" stroke="#e5e7eb" /></svg>
                                    @endif
                                    {{ $option->name }}
                                    @unless ($option->available)
                                        <span class="sr-only">({{ text('shop::storefront.availability.unavailable') }})</span>
                                    @endunless
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </fieldset>
            @endforeach

            <form class="mt-7 flex flex-col gap-3" method="POST" action="{{ route(\Simplysmart\Shop\Http\Controllers\Storefront\CartController::ADD) }}">
                @csrf
                <input type="hidden" name="variant" value="{{ $variant->token }}">
                <x-shop::messages :fields="['quantity']" />
                <div class="flex items-end gap-3">
                    <div class="w-24">
                        <x-shop::field id="product-quantity" name="quantity" type="number" :label="text('shop::cart.quantity')" value="{{ old('quantity', 1) }}" min="1" max="{{ \Simplysmart\Shop\Models\CartItem::MAX_QUANTITY }}" inputmode="numeric" required />
                    </div>
                    <x-shop::button class="flex-1" variant="primary" size="lg" :icon="\Simplysmart\Shop\Enums\Icon::Cart" :disabled="$availability === 'unavailable'">{{ text('shop::storefront.product.add_to_cart') }}</x-shop::button>
                </div>
            </form>

            @if ($features !== [])
                <section class="mt-8" aria-labelledby="product-features">
                    <h2 class="mb-3 text-[13px] font-extrabold uppercase tracking-wider" id="product-features">{{ text('shop::storefront.product.features') }}</h2>
                    <dl class="divide-y divide-line-100 rounded-2xl border border-line-200 px-5">
                        @foreach ($features as $name => $values)
                            <div class="flex justify-between gap-4 py-3 text-sm"><dt class="text-ink-400">{{ $name }}</dt><dd class="font-semibold text-ink-900">{{ $values }}</dd></div>
                        @endforeach
                    </dl>
                </section>
            @endif
        </div>
    </div>

    @if ($description !== '')
        <section class="sh-wrap pb-16" aria-labelledby="product-description">
            <h2 class="mb-4 text-2xl font-extrabold tracking-tight" id="product-description">{{ text('shop::storefront.product.description') }}</h2>
            <div class="sh-prose max-w-[70ch] text-[15px] text-ink-700">{!! $description !!}</div>
        </section>
    @endif
@endsection
