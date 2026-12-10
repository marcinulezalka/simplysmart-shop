{{-- Sekcja „Produkty” (demo2: bestsellers): karty produktów w siatce, nagłówek z odnośnikiem. $block (karty w `cards`),
$index. --}}
<section class="sh-wrap pt-14" @if ($block->heading !== null) aria-labelledby="section-{{ $index }}" @endif>
    @include('shop::storefront.sections.heading', ['block' => $block, 'id' => 'section-' . $index])
    <ul class="grid grid-cols-2 gap-5 lg:grid-cols-4">
        @foreach ($block->cards as $card)
            <li><x-shop::product-card :name="$card->name" :href="$card->url" :price="$card->price" :old-price="$card->oldPrice" :badge="$card->badge" :image="$card->image" :image-alt="$card->imageAlt" /></li>
        @endforeach
    </ul>
</section>
