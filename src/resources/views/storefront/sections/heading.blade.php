{{-- Nagłówek sekcji listy (kafle, produkty): tytuł i odnośnik „zobacz wszystkie”. $block (Storefront\SectionBlock),
$id (id nagłówka). --}}
@if ($block->heading !== null || $block->linkUrl !== null)
    <div class="mb-5 flex items-baseline justify-between gap-4">
        @if ($block->heading !== null)
            <h2 class="m-0 text-[28px] font-extrabold tracking-tight" id="{{ $id }}">{{ $block->heading }}</h2>
        @endif
        @if ($block->linkUrl !== null)
            <a class="flex items-center gap-1.5 text-sm font-bold" href="{{ $block->linkUrl }}">{{ $block->linkLabel }} <x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::ArrowRight" /></a>
        @endif
    </div>
@endif
