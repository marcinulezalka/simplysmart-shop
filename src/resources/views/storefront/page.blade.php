{{-- Strona witryny z sekcji (Http\Controllers\Storefront\PageController; demo2: pages/home): tytuł i wstęp (na stronie
głównej tylko dla czytników ekranu — stronę otwiera pierwsza sekcja), potem sekcje w kolejności
(`shop::storefront.sections.<rodzaj>`). $page, $translation (Models\PageTranslation), $blocks
(list<Storefront\SectionBlock>), $canonical. --}}
@extends('shop::layouts.storefront')

@section('title', $translation->seo_title ?? $translation->name)

@push('head')
    @if ($translation->seo_description !== null)
        <meta name="description" content="{{ $translation->seo_description }}">
    @endif
    @if ($canonical !== null)
        <link rel="canonical" href="{{ $canonical }}">
    @endif
@endpush

@section('content')
    @if ($page->is_default)
        <h1 class="sr-only">{{ $translation->name }}</h1>
    @else
        <div class="sh-wrap pt-6">
            <x-shop::breadcrumbs :trail="[]" :current="$translation->name" />
            <h1 class="mb-1.5 mt-3 text-[34px] font-extrabold tracking-tight">{{ $translation->name }}</h1>
            @if ($translation->description !== null)
                <p class="m-0 max-w-[60ch] text-[15px] text-ink-500">{{ $translation->description }}</p>
            @endif
        </div>
    @endif

    @foreach ($blocks as $block)
        @include('shop::storefront.sections.' . $block->type->value, ['block' => $block, 'index' => $loop->index])
    @endforeach
@endsection
