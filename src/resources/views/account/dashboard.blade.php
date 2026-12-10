@extends('shop::layouts.page')

@section('eyebrow', text('shop::layout.name'))
@section('title', text('shop::layout.account.title'))
@section('lead', text('shop::layout.account.lead'))

@section('actions')
    <x-shop::button variant="secondary" :href="route('shop.account.security')" :icon="\Simplysmart\Shop\Enums\Icon::Lock">{{ text('shop::layout.account.security') }}</x-shop::button>
    <form method="POST" action="{{ route('shop.auth.logout') }}">
        @csrf
        <x-shop::button variant="secondary" :icon="\Simplysmart\Shop\Enums\Icon::SignOut">{{ text('shop::layout.account.sign_out') }}</x-shop::button>
    </form>
@endsection
