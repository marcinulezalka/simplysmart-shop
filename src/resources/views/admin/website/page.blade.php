{{-- Ekran strony witryny (Http\Controllers\Admin\PageController::edit): ustawienia i treść strony w językach, sekcje
w kolejności wyświetlania (zmiana w rozwijanym formularzu, przesunięcie w górę i w dół, usunięcie) i dodanie sekcji
na koniec strony. $page (z `translations` i `sections`), $locales, $rows (list<Queries\CategoryRow>), $types, $styles,
$sorts, $icons (list<Enums\Icon> wyróżników). --}}
@extends('shop::admin.layouts.panel')

@section('title', $page->translations->firstWhere('locale', $locales[0])?->name ?? $page->name)

@section('content')
    @php($options = ['locales' => $locales, 'rows' => $rows, 'types' => $types, 'styles' => $styles, 'sorts' => $sorts, 'icons' => $icons])
    <p><a class="pg-button pg-button--text" href="{{ route('shop_admin.website.pages.index') }}">{{ text('shop::admin.pages.back') }}</a></p>

    <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('shop_admin.website.pages.update', ['page' => $page->token]) }}" aria-labelledby="page-settings">
        @csrf
        @method('PUT')
        <h2 class="pg-card__title" id="page-settings">{{ text('shop::admin.pages.settings') }}</h2>
        @include('shop::admin.website.page-fields', ['page' => $page, 'form' => $page->token])
        <p><button class="pg-button" type="submit"><x-polygon::icon name="save" />{{ text('shop::admin.actions.save') }}</button></p>
    </form>

    <h2 class="pg-panel__heading">{{ text('shop::admin.blocks.title', ['count' => local_number($page->sections->count())]) }}</h2>
    @if ($page->sections->isEmpty())
        <p class="pg-panel__muted">{{ text('shop::admin.blocks.empty') }}</p>
    @else
        <ol class="pg-panel__entries">
            @foreach ($page->sections as $section)
                <li class="pg-panel__entry pg-card pg-card--outlined" aria-labelledby="section-{{ $section->token }}">
                    <div class="pg-panel__entry-head">
                        <div class="pg-panel__entry-text">
                            <h3 class="pg-panel__entry-name pg-title-medium" id="section-{{ $section->token }}">{{ $section->type->label() }}</h3>
                            <p class="pg-panel__entry-meta">
                                @if ($section->text('heading', $locales[0], $locales[0]) !== null)
                                    <span>{{ $section->text('heading', $locales[0], $locales[0]) }}</span>
                                @endif
                                @if ($section->category !== null)
                                    <span class="pg-badge">{{ $section->category->name }}</span>
                                @endif
                                @unless ($section->is_active)
                                    <span class="pg-badge">{{ text('shop::admin.blocks.hidden') }}</span>
                                @endunless
                            </p>
                        </div>
                    </div>
                    <div class="pg-panel__entry-actions">
                        <details class="pg-panel__entry-details" @if (old('_form') === $section->token) open @endif>
                            <summary class="pg-button pg-button--text"><x-polygon::icon name="edit" />{{ text('shop::admin.actions.edit') }}</summary>
                            <form method="POST" action="{{ route('shop_admin.website.pages.sections.update', ['section' => $section->token]) }}" class="pg-panel__fields">
                                @csrf
                                @method('PUT')
                                @include('shop::admin.website.section-fields', ['section' => $section, 'form' => $section->token, ...$options])
                                <p><button class="pg-button" type="submit"><x-polygon::icon name="save" />{{ text('shop::admin.actions.save') }}</button></p>
                            </form>
                        </details>
                        @unless ($loop->first)
                            <form method="POST" action="{{ route('shop_admin.website.pages.sections.move', ['section' => $section->token]) }}">
                                @csrf
                                <input type="hidden" name="direction" value="up">
                                <button class="pg-button pg-button--text" type="submit">{{ text('shop::admin.blocks.up') }}</button>
                            </form>
                        @endunless
                        @unless ($loop->last)
                            <form method="POST" action="{{ route('shop_admin.website.pages.sections.move', ['section' => $section->token]) }}">
                                @csrf
                                <input type="hidden" name="direction" value="down">
                                <button class="pg-button pg-button--text" type="submit">{{ text('shop::admin.blocks.down') }}</button>
                            </form>
                        @endunless
                        <form method="POST" action="{{ route('shop_admin.website.pages.sections.destroy', ['section' => $section->token]) }}">
                            @csrf
                            @method('DELETE')
                            <button class="pg-button pg-button--text pg-panel__danger" type="submit"><x-polygon::icon name="delete" />{{ text('shop::admin.actions.delete') }}</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ol>
    @endif

    <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('shop_admin.website.pages.sections.store', ['page' => $page->token]) }}" aria-labelledby="section-new">
        @csrf
        <h2 class="pg-card__title" id="section-new">{{ text('shop::admin.blocks.create') }}</h2>
        <p class="pg-panel__muted">{{ text('shop::admin.blocks.create_hint') }}</p>
        @include('shop::admin.website.section-fields', ['section' => null, 'form' => 'new-section', ...$options])
        <p><button class="pg-button" type="submit"><x-polygon::icon name="add" />{{ text('shop::admin.actions.add') }}</button></p>
    </form>

    @unless ($page->is_default)
        <form class="pg-panel__section" method="POST" action="{{ route('shop_admin.website.pages.destroy', ['page' => $page->token]) }}">
            @csrf
            @method('DELETE')
            <button class="pg-button pg-button--text pg-panel__danger" type="submit"><x-polygon::icon name="delete" />{{ text('shop::admin.pages.delete') }}</button>
        </form>
    @endunless
@endsection
