{{-- Sekcja „Baner główny” (demo2: hero). $block, $index. --}}
<section class="sh-wrap pt-7" aria-label="{{ $block->heading }}">
    @include('shop::storefront.sections.banner', ['block' => $block, 'large' => true])
</section>
