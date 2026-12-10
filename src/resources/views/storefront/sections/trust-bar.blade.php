{{-- Sekcja „Wyróżniki” (demo2: components/trust-bar): ikona, tytuł i podpis w pasku między liniami. $block (wyróżniki
w `items`), $index. --}}
<section class="sh-wrap pt-14" @if ($block->heading !== null) aria-labelledby="section-{{ $index }}" @else aria-label="{{ text('shop::storefront.sections.trust') }}" @endif>
    @if ($block->heading !== null)
        <h2 class="mb-5 text-[28px] font-extrabold tracking-tight" id="section-{{ $index }}">{{ $block->heading }}</h2>
    @endif
    <ul class="grid gap-4 border-y border-line-200 py-8 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($block->items as $item)
            <li class="flex items-center gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-50">
                    <x-shop::icon :icon="$item['icon']" class="sh-icon text-2xl text-brand-600" />
                </span>
                <span>
                    <span class="block text-[15px] font-bold">{{ $item['title'] }}</span>
                    @if ($item['text'] !== null)
                        <span class="block text-[13px] text-ink-400">{{ $item['text'] }}</span>
                    @endif
                </span>
            </li>
        @endforeach
    </ul>
</section>
