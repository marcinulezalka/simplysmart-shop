{{-- Pulpit panelu sklepu /admiro (etap 0): wstęp i karta każdej sekcji panelu, którą konto może otworzyć
(Navigation\AdminNavigation; te same grupy dostaje layout przez `$navigation`), w M3 panelu polygonu. --}}
@extends('shop::admin.layouts.panel')
@inject('adminNavigation', \Simplysmart\Shop\Navigation\AdminNavigation::class)
@php($navigation = $adminNavigation->groups(request()))

@section('title', text('shop::admin.sections.dashboard.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('shop::layout.admin.lead') }}</p>

    <ul class="pg-panel__cards">
        @foreach ($navigation as $items)
            @foreach ($items as $card)
                <li>
                    <a class="pg-panel__card pg-card pg-card--outlined" href="{{ $card->url }}">
                        <span class="pg-panel__card-icon"><x-polygon::icon :name="$card->item->icon" /></span>
                        <span class="pg-card__title">{{ $card->item->label }}</span>
                        <span class="pg-card__text">{{ $card->item->description }}</span>
                    </a>
                </li>
            @endforeach
        @endforeach
    </ul>
@endsection
