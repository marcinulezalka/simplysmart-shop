{{-- Sekcja „Kategorie” (Http\Controllers\Admin\CategoryController): drzewo kategorii organizacji z wcięciem, adresem
w języku domyślnym i stanem; z `catalog.manage` dodanie, zmiana w rozwijanym formularzu i usunięcie (pusta gałąź).
$rows: list<Queries\CategoryRow>, $locales, $canManage. --}}
@extends('shop::admin.layouts.panel')

@section('title', text('shop::admin.sections.categories.label'))

@section('content')
    @php($rows = collect($rows))
    <p class="pg-panel__lead pg-body-large">{{ text('shop::admin.categories.lead') }}</p>

    @if ($canManage)
        <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('shop_admin.catalog.categories.store') }}">
            @csrf
            <h2 class="pg-card__title">{{ text('shop::admin.categories.create') }}</h2>
            @include('shop::admin.catalog.categories.fields', ['category' => null, 'form' => 'new'])
            <p><button class="pg-button" type="submit"><x-polygon::icon name="add" />{{ text('shop::admin.actions.add') }}</button></p>
        </form>
    @endif

    <h2 class="pg-panel__heading">{{ text('shop::admin.categories.count', ['count' => local_number($rows->count())]) }}</h2>
    @if ($rows->isEmpty())
        <p class="pg-panel__muted">{{ text('shop::admin.categories.empty') }}</p>
    @else
        <ul class="pg-panel__entries">
            @foreach ($rows as $row)
                @php($category = $row->category)
                @php($translation = $category->translations->firstWhere('locale', $locales[0]))
                <li class="pg-panel__entry pg-card pg-card--outlined" aria-labelledby="category-{{ $category->token }}">
                    <div class="pg-panel__entry-head">
                        <div class="pg-panel__entry-text">
                            <h3 class="pg-panel__entry-name pg-title-medium" id="category-{{ $category->token }}">@if ($row->depth > 0)<span class="pg-panel__muted" aria-hidden="true">{{ str_repeat('— ', $row->depth) }}</span>@endif{{ $translation?->name ?? $category->name }}</h3>
                            <p class="pg-panel__entry-meta">
                                @if ($translation !== null)
                                    <code>/{{ $translation->slug }}</code>
                                @endif
                                @foreach ($category->translations as $other)
                                    <span class="pg-badge">{{ strtoupper($other->locale) }}</span>
                                @endforeach
                                @unless ($category->is_active)
                                    <span class="pg-badge">{{ text('shop::admin.categories.hidden') }}</span>
                                @endunless
                            </p>
                        </div>
                    </div>
                    @if ($canManage)
                        <div class="pg-panel__entry-actions">
                            <details class="pg-panel__entry-details" @if (old('_form') === $category->token) open @endif>
                                <summary class="pg-button pg-button--text"><x-polygon::icon name="edit" />{{ text('shop::admin.actions.edit') }}</summary>
                                <form method="POST" action="{{ route('shop_admin.catalog.categories.update', ['category' => $category->token]) }}" class="pg-panel__fields">
                                    @csrf
                                    @method('PUT')
                                    @include('shop::admin.catalog.categories.fields', ['category' => $category, 'form' => $category->token])
                                    <p><button class="pg-button" type="submit"><x-polygon::icon name="save" />{{ text('shop::admin.actions.save') }}</button></p>
                                </form>
                            </details>
                            <form method="POST" action="{{ route('shop_admin.catalog.categories.destroy', ['category' => $category->token]) }}">
                                @csrf
                                @method('DELETE')
                                <button class="pg-button pg-button--text pg-panel__danger" type="submit"><x-polygon::icon name="delete" />{{ text('shop::admin.actions.delete') }}</button>
                            </form>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
@endsection
