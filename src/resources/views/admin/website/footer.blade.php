{{-- Sekcja „Stopka” (Http\Controllers\Admin\FooterController): kolumny stopki witryny z odnośnikami (strona witryny
albo adres) — dodanie, zmiana w rozwijanym formularzu i usunięcie. Kolumna konta klienta i prawa autorskie są stałe.
$columns (Collection<Models\FooterColumn> z `links.page`), $pages, $locales. --}}
@extends('shop::admin.layouts.panel')

@section('title', text('shop::admin.sections.footer.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('shop::admin.footer.lead') }}</p>

    <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('shop_admin.website.footer.columns.store') }}">
        @csrf
        <h2 class="pg-card__title">{{ text('shop::admin.footer.create') }}</h2>
        @include('shop::admin.website.footer-column-fields', ['column' => null, 'form' => 'new'])
        <p><button class="pg-button" type="submit"><x-polygon::icon name="add" />{{ text('shop::admin.actions.add') }}</button></p>
    </form>

    <h2 class="pg-panel__heading">{{ text('shop::admin.footer.count', ['count' => local_number($columns->count())]) }}</h2>
    @if ($columns->isEmpty())
        <p class="pg-panel__muted">{{ text('shop::admin.footer.empty') }}</p>
    @endif
    <ul class="pg-panel__entries">
        @foreach ($columns as $column)
            <li class="pg-panel__entry pg-card pg-card--outlined" aria-labelledby="column-{{ $column->token }}">
                <div class="pg-panel__entry-head">
                    <div class="pg-panel__entry-text">
                        <h3 class="pg-panel__entry-name pg-title-medium" id="column-{{ $column->token }}">{{ $column->name }}</h3>
                        @unless ($column->is_active)
                            <p class="pg-panel__entry-meta"><span class="pg-badge">{{ text('shop::admin.footer.hidden') }}</span></p>
                        @endunless
                    </div>
                </div>
                <div class="pg-panel__entry-actions">
                    <details class="pg-panel__entry-details" @if (old('_form') === $column->token) open @endif>
                        <summary class="pg-button pg-button--text"><x-polygon::icon name="edit" />{{ text('shop::admin.actions.edit') }}</summary>
                        <form method="POST" action="{{ route('shop_admin.website.footer.columns.update', ['column' => $column->token]) }}" class="pg-panel__fields">
                            @csrf
                            @method('PUT')
                            @include('shop::admin.website.footer-column-fields', ['column' => $column, 'form' => $column->token])
                            <p><button class="pg-button" type="submit"><x-polygon::icon name="save" />{{ text('shop::admin.actions.save') }}</button></p>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('shop_admin.website.footer.columns.destroy', ['column' => $column->token]) }}">
                        @csrf
                        @method('DELETE')
                        <button class="pg-button pg-button--text pg-panel__danger" type="submit"><x-polygon::icon name="delete" />{{ text('shop::admin.actions.delete') }}</button>
                    </form>
                </div>

                <h4 class="pg-title-small">{{ text('shop::admin.footer.links') }}</h4>
                @if ($column->links->isEmpty())
                    <p class="pg-panel__muted">{{ text('shop::admin.footer.no_links') }}</p>
                @else
                    <ul class="pg-panel__entries">
                        @foreach ($column->links as $link)
                            <li class="pg-panel__entry" aria-labelledby="link-{{ $link->token }}">
                                <div class="pg-panel__entry-head">
                                    <div class="pg-panel__entry-text">
                                        <p class="pg-panel__entry-name" id="link-{{ $link->token }}">{{ $link->name }}
                                            <span class="pg-panel__muted">→ {{ $link->page?->name ?? $link->url }}</span>
                                            @unless ($link->is_active)
                                                <span class="pg-badge">{{ text('shop::admin.footer.hidden') }}</span>
                                            @endunless
                                        </p>
                                    </div>
                                </div>
                                <div class="pg-panel__entry-actions">
                                    <details class="pg-panel__entry-details" @if (old('_form') === $link->token) open @endif>
                                        <summary class="pg-button pg-button--text"><x-polygon::icon name="edit" />{{ text('shop::admin.actions.edit') }}</summary>
                                        <form method="POST" action="{{ route('shop_admin.website.footer.links.update', ['link' => $link->token]) }}" class="pg-panel__fields">
                                            @csrf
                                            @method('PUT')
                                            @include('shop::admin.website.footer-link-fields', ['link' => $link, 'form' => $link->token])
                                            <p><button class="pg-button" type="submit"><x-polygon::icon name="save" />{{ text('shop::admin.actions.save') }}</button></p>
                                        </form>
                                    </details>
                                    <form method="POST" action="{{ route('shop_admin.website.footer.links.destroy', ['link' => $link->token]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="pg-button pg-button--text pg-panel__danger" type="submit"><x-polygon::icon name="delete" />{{ text('shop::admin.actions.delete') }}</button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <details class="pg-panel__entry-details" @if (old('_form') === 'link-' . $column->token) open @endif>
                    <summary class="pg-button pg-button--text"><x-polygon::icon name="add" />{{ text('shop::admin.footer.add_link') }}</summary>
                    <form method="POST" action="{{ route('shop_admin.website.footer.links.store', ['column' => $column->token]) }}" class="pg-panel__fields">
                        @csrf
                        @include('shop::admin.website.footer-link-fields', ['link' => null, 'form' => 'link-' . $column->token])
                        <p><button class="pg-button" type="submit"><x-polygon::icon name="add" />{{ text('shop::admin.actions.add') }}</button></p>
                    </form>
                </details>
            </li>
        @endforeach
    </ul>
@endsection
