{{-- Przycisk Emerald & Ink (demo2: components/button): pigułka w wariancie `primary` (zielony CTA) albo `secondary`
(obrys tuszem), rozmiary `sm` / `md` / `lg`, `block` — cała szerokość. Z `href` renderuje link, bez — <button>
(domyślnie `type="submit"`). Props: $variant, $size, $block, $href, $icon (Enums\Icon przed tekstem), $iconRight (po). --}}
@props(['variant' => 'primary', 'size' => 'md', 'block' => false, 'href' => null, 'icon' => null, 'iconRight' => null])
@php
    $classes = [
        'inline-flex items-center justify-center gap-2 rounded-pill font-bold transition cursor-pointer disabled:cursor-not-allowed disabled:opacity-60',
        match ($variant) {
            'secondary' => 'border border-ink-900 bg-white text-ink-900 hover:bg-ink-900 hover:text-white',
            default => 'bg-brand-600 text-white shadow-sm hover:bg-brand-700 hover:text-white',
        },
        match ($size) {
            'sm' => 'h-10 px-4 text-sm',
            'lg' => 'h-[52px] px-7 text-base',
            default => 'h-11 px-5 text-sm',
        },
        'w-full' => $block,
    ];
@endphp
@if ($href !== null)
    <a {{ $attributes->class($classes) }} href="{{ $href }}">
@else
    <button {{ $attributes->class($classes)->merge(['type' => 'submit']) }}>
@endif
    @if ($icon !== null)<x-shop::icon :icon="$icon" class="sh-icon text-lg" />@endif
    {{ $slot }}
    @if ($iconRight !== null)<x-shop::icon :icon="$iconRight" class="sh-icon text-lg" />@endif
@if ($href !== null)
    </a>
@else
    </button>
@endif
