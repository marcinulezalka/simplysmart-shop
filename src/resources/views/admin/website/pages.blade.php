{{-- Sekcja „Strony” (Http\Controllers\Admin\PageController::index): strony witryny organizacji (główna pierwsza)
z adresem, językami, liczbą sekcji i stanem; dodanie nowej strony prowadzi na jej ekran. $pages: Collection<Models\Page>
(z `translations` i `sections_count`), $locales. --}}
@extends('shop::admin.layouts.panel')

@section('title', text('shop::admin.sections.pages.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('shop::admin.pages.lead') }}</p>

    <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('shop_admin.website.pages.store') }}">
        @csrf
        <h2 class="pg-card__title">{{ text('shop::admin.pages.create') }}</h2>
        @include('shop::admin.website.page-fields', ['page' => null, 'form' => 'new'])
        <p><button class="pg-button" type="submit"><x-polygon::icon name="add" />{{ text('shop::admin.actions.add') }}</button></p>
    </form>

    <h2 class="pg-panel__heading">{{ text('shop::admin.pages.count', ['count' => local_number($pages->count())]) }}</h2>
    @if ($pages->isEmpty())
        <p class="pg-panel__muted">{{ text('shop::admin.pages.empty') }}</p>
    @else
        <ul class="pg-panel__entries">
            @foreach ($pages as $page)
                @php($translation = $page->translations->firstWhere('locale', $locales[0]))
                <li class="pg-panel__entry pg-card pg-card--outlined" aria-labelledby="page-{{ $page->token }}">
                    <div class="pg-panel__entry-head">
                        <div class="pg-panel__entry-text">
                            <h3 class="pg-panel__entry-name pg-title-medium" id="page-{{ $page->token }}">{{ $translation?->name ?? $page->name }}</h3>
                            <p class="pg-panel__entry-meta">
                                <code>{{ $page->is_default ? '/' : '/strona/' . $translation?->slug }}</code>
                                @foreach ($page->translations as $other)
                                    <span class="pg-badge">{{ strtoupper($other->locale) }}</span>
                                @endforeach
                                @if ($page->is_default)
                                    <span class="pg-badge pg-badge--info">{{ text('shop::admin.pages.home_badge') }}</span>
                                @endif
                                @unless ($page->is_active)
                                    <span class="pg-badge">{{ text('shop::admin.pages.draft') }}</span>
                                @endunless
                                <span class="pg-panel__muted">{{ text('shop::admin.pages.sections_count', ['count' => local_number((int) $page->getAttribute('sections_count'))]) }}</span>
                            </p>
                        </div>
                    </div>
                    <div class="pg-panel__entry-actions">
                        <a class="pg-button pg-button--text" href="{{ route('shop_admin.website.pages.edit', ['page' => $page->token]) }}"><x-polygon::icon name="edit" />{{ text('shop::admin.pages.open') }}</a>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
