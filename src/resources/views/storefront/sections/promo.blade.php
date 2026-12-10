{{-- Sekcja „Promocja” (demo2: promo split, jeden baner na sekcję). $block, $index. --}}
<section class="sh-wrap pt-14" aria-label="{{ $block->heading }}">
    @include('shop::storefront.sections.banner', ['block' => $block, 'large' => false])
</section>
