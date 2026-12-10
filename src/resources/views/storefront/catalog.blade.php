{{-- Lista produktów witryny (Http\Controllers\Storefront\CatalogController — kategoria i wyszukiwanie; demo2:
pages/category): okruszki, tytuł i opis, filtry cech (formularz GET, w cesze dowolna z wartości, między cechami
wszystkie; kolor jako próbnik SVG — bez stylów inline, CSP), sortowanie, karty produktów i paginacja. Bez JavaScriptu.
$title, $lead, $seoTitle, $seoDescription, $canonical, $trail, $action, $products (?LengthAwarePaginator — null na
wyszukiwarce bez frazy), $cards (list<Storefront\ProductCard>), $facets (Collection<Models\Feature> z `values`), $selected
(tokeny wartości), $sort, $sorts, $search, $locale. --}}
@extends('shop::layouts.storefront')

@section('title', $seoTitle ?? $title)

@push('head')
    @if ($seoDescription !== null)
        <meta name="description" content="{{ $seoDescription }}">
    @endif
    @if ($canonical !== null)
        <link rel="canonical" href="{{ $canonical }}">
    @endif
    @if ($search !== null || $selected !== [])
        <meta name="robots" content="noindex, follow">
    @endif
@endpush

@section('content')
    <div class="sh-wrap pt-6">
        <x-shop::breadcrumbs :trail="$trail" :current="$trail === [] ? $title : null" />
        <h1 class="mb-1.5 mt-3 text-[34px] font-extrabold tracking-tight">{{ $title }}</h1>
        @if ($lead !== null)
            <p class="m-0 max-w-[60ch] text-[15px] text-ink-500">{{ $lead }}</p>
        @endif
    </div>

    @if ($products === null)
        <div class="sh-wrap py-16 text-center text-ink-500">
            <x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Search" class="sh-icon text-[40px] text-ink-300" />
            <p class="mt-3 text-[15px]">{{ text('shop::storefront.search.prompt') }}</p>
        </div>
    @else
        <form class="sh-wrap grid items-start gap-9 pb-16 pt-7 md:grid-cols-[260px_1fr]" method="GET" action="{{ $action }}">
            @if ($search !== null)
                <input type="hidden" name="q" value="{{ $search }}">
            @endif
            <aside class="md:sticky md:top-[150px]" aria-labelledby="shop-filters">
                <div class="mb-2 flex items-baseline justify-between">
                    <h2 class="flex items-center gap-2 text-base font-extrabold" id="shop-filters"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Filters" />{{ text('shop::storefront.filters.title') }}</h2>
                    @if ($selected !== [])
                        <a class="text-xs font-bold text-brand-600" href="{{ $action }}{{ $search !== null ? '?q=' . urlencode($search) : '' }}">{{ text('shop::storefront.filters.clear') }}</a>
                    @endif
                </div>
                @foreach ($facets as $feature)
                    <fieldset class="border-t border-line-200 py-[18px]">
                        <legend class="mb-3 text-[13px] font-extrabold uppercase tracking-wider">{{ $feature->translatedName($locale) }}</legend>
                        @foreach ($feature->values as $value)
                            <label class="flex cursor-pointer items-center gap-2.5 py-1.5 text-sm text-ink-700">
                                <input class="h-[18px] w-[18px] rounded-[5px] border-2 border-line-200 text-brand-600 focus:ring-brand-600" type="checkbox" name="f[]" value="{{ $value->token }}" @checked(in_array($value->token, $selected, true))>
                                @if ($value->color !== null)
                                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="10" r="9" fill="{{ $value->color }}" stroke="#e5e7eb" /></svg>
                                @endif
                                <span class="flex-1">{{ $value->translatedName($locale) }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                @endforeach
                <div class="border-t border-line-200 pt-[18px]">
                    <x-shop::button type="submit" variant="secondary" :block="true">{{ text('shop::storefront.filters.apply') }}</x-shop::button>
                </div>
            </aside>

            <div>
                <div class="mb-2 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm text-ink-500">{{ text('shop::storefront.count', ['count' => local_number($products->total())]) }}</p>
                    <label class="flex items-center gap-2 text-sm text-ink-500">{{ text('shop::storefront.sort.label') }}:
                        <select class="cursor-pointer rounded-pill border border-line-200 bg-white px-3.5 py-2 text-sm font-semibold text-ink-900 focus:border-brand-600 focus:ring-0" name="sort">
                            @foreach ($sorts as $option)
                                <option value="{{ $option->value }}" @selected($option === $sort)>{{ $option->label() }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                @if ($cards === [])
                    <p class="py-16 text-center text-[15px] text-ink-400">{{ text('shop::storefront.empty') }}</p>
                @else
                    <ul class="mt-4 grid grid-cols-2 gap-5 lg:grid-cols-3">
                        @foreach ($cards as $card)
                            <li><x-shop::product-card :name="$card->name" :href="$card->url" :price="$card->price" :old-price="$card->oldPrice" :badge="$card->badge" :image="$card->image" :image-alt="$card->imageAlt" /></li>
                        @endforeach
                    </ul>
                @endif
                <x-shop::pagination :paginator="$products" />
            </div>
        </form>
    @endif
@endsection
