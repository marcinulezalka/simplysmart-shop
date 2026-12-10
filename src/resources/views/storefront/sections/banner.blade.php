{{-- Baner sekcji (baner główny i promocja; demo2: hero i promo split): tło według wyglądu, nagłówek, tekst i przycisk.
$block (Storefront\SectionBlock), $large (baner główny). --}}
@php($dark = $block->style !== \Simplysmart\Shop\Enums\SectionStyle::Light)
<div @class([
    'flex flex-col justify-center overflow-hidden',
    'min-h-[340px] rounded-3xl px-8 py-14 sm:px-14 sm:py-16' => $large,
    'min-h-[200px] rounded-2xl p-10' => ! $large,
    'bg-gradient-to-br from-brand-600 to-brand-500 text-white' => $block->style === \Simplysmart\Shop\Enums\SectionStyle::Brand,
    'bg-gradient-to-br from-ink-900 to-ink-700 text-white' => $block->style === \Simplysmart\Shop\Enums\SectionStyle::Dark,
    'border border-brand-100 bg-brand-50 text-ink-900' => ! $dark,
])>
    <h2 @class([
        'm-0 font-extrabold',
        'max-w-[16ch] text-[40px] leading-[1.05] tracking-tightest sm:text-[52px]' => $large,
        'max-w-[18ch] text-[30px] tracking-tight' => ! $large,
    ])>{{ $block->heading }}</h2>
    @if ($block->body !== null)
        <p @class(['mt-4 max-w-[44ch] leading-relaxed', 'text-[17px] opacity-90' => $dark, 'text-[15px] text-ink-500' => ! $dark])>{{ $block->body }}</p>
    @endif
    @if ($block->linkUrl !== null)
        <div class="mt-7">
            <x-shop::button :href="$block->linkUrl" :variant="$dark ? 'secondary' : 'primary'" :size="$large ? 'lg' : 'md'" :icon-right="\Simplysmart\Shop\Enums\Icon::ArrowRight">{{ $block->linkLabel }}</x-shop::button>
        </div>
    @endif
</div>
