{{-- Odznaka (demo2: components/badge): pigułka w tonie `brand`, `accent` (promocje), `success`, `danger`, `warning`
albo `neutral`; `solid` — pełne tło zamiast jasnego. Props: $tone, $solid. --}}
@props(['tone' => 'brand', 'solid' => false])
@php
    $toneClasses = match ($tone) {
        'accent' => $solid ? 'bg-accent-600 text-white' : 'bg-accent-100 text-accent-600',
        'success' => $solid ? 'bg-success-600 text-white' : 'bg-success-100 text-success-600',
        'danger' => $solid ? 'bg-danger-600 text-white' : 'bg-danger-100 text-danger-600',
        'warning' => $solid ? 'bg-warning-600 text-white' : 'bg-warning-100 text-warning-600',
        'neutral' => $solid ? 'bg-ink-900 text-white' : 'bg-surface-2 text-ink-700',
        default => $solid ? 'bg-brand-600 text-white' : 'bg-brand-50 text-brand-700',
    };
@endphp
<span {{ $attributes->class(['inline-flex items-center rounded-pill px-2.5 py-1 text-xs font-bold', $toneClasses]) }}>{{ $slot }}</span>
