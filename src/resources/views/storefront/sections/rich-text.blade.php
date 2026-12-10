{{-- Sekcja „Tekst”: nagłówek i treść z Markdown (View\RichText polygonu). $block (HTML w `html`), $index. --}}
<section class="sh-wrap pt-14" @if ($block->heading !== null) aria-labelledby="section-{{ $index }}" @endif>
    @if ($block->heading !== null)
        <h2 class="mb-4 text-[28px] font-extrabold tracking-tight" id="section-{{ $index }}">{{ $block->heading }}</h2>
    @endif
    @if ($block->html !== null)
        <div class="sh-prose max-w-[70ch] text-[15px] text-ink-700">{!! $block->html !!}</div>
    @endif
</section>
