{{-- Sekcja „Kafle kategorii” (demo2: category tiles): kategorie z ikoną na jasnym tle, nagłówek z odnośnikiem.
$block (kafle w `tiles`), $index. --}}
<section class="sh-wrap pt-14" @if ($block->heading !== null) aria-labelledby="section-{{ $index }}" @endif>
    @include('shop::storefront.sections.heading', ['block' => $block, 'id' => 'section-' . $index])
    <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($block->tiles as $tile)
            <li>
                <a class="group block overflow-hidden rounded-2xl border border-line-200 text-center text-ink-900 transition hover:-translate-y-0.5 hover:text-ink-900 hover:shadow-lift" href="{{ $tile->url }}">
                    <span @class(['flex aspect-square items-center justify-center', 'bg-brand-50' => $loop->odd, 'bg-surface-2' => $loop->even])>
                        <x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Category" class="sh-icon text-[38px] text-brand-600" />
                    </span>
                    <span class="block px-2 py-3 text-sm font-bold">{{ $tile->name }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</section>
