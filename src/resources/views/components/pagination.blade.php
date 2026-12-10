{{-- Paginacja listy witryny (demo2: kategoria): poprzednia i następna strona oraz numer strony; parametry listy
zostają w adresie (withQueryString). Props: $paginator (LengthAwarePaginator). --}}
@props(['paginator'])
@if ($paginator->hasPages())
    <nav class="mt-11 flex items-center justify-center gap-2" aria-label="{{ text('shop::storefront.pages.label') }}">
        @if ($paginator->previousPageUrl() !== null)
            <a class="flex h-10 w-10 items-center justify-center rounded-[10px] border border-line-200 text-ink-700 hover:border-brand-600" href="{{ $paginator->previousPageUrl() }}" rel="prev"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::ChevronLeft" /><span class="sr-only">{{ text('shop::storefront.pages.previous') }}</span></a>
        @endif
        <span class="px-3 text-sm font-bold text-ink-700">{{ text('shop::storefront.pages.page', ['page' => local_number($paginator->currentPage()), 'pages' => local_number($paginator->lastPage())]) }}</span>
        @if ($paginator->nextPageUrl() !== null)
            <a class="flex h-10 w-10 items-center justify-center rounded-[10px] border border-line-200 text-ink-700 hover:border-brand-600" href="{{ $paginator->nextPageUrl() }}" rel="next"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::ChevronRight" /><span class="sr-only">{{ text('shop::storefront.pages.next') }}</span></a>
        @endif
    </nav>
@endif
