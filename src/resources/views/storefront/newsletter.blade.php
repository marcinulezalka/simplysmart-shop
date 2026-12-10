{{-- Strona newslettera (Http\Controllers\Storefront\NewsletterController): komunikat potwierdzenia albo wypisu, a przy
pytaniu o wypis — przycisk (POST na podpisany adres wypisu, bez tokenu CSRF). $message, $action (?string). --}}
@extends('shop::layouts.storefront')

@section('title', text('shop::newsletter.title'))

@section('content')
    <div class="sh-wrap flex max-w-2xl flex-col items-start gap-5 py-16">
        <h1 class="m-0 text-[34px] font-extrabold tracking-tight">{{ text('shop::newsletter.title') }}</h1>
        <p class="m-0 text-[15px] text-ink-700">{{ $message }}</p>
        @if ($action !== null)
            <form method="POST" action="{{ $action }}">
                <x-shop::button variant="secondary">{{ text('shop::newsletter.unsubscribe') }}</x-shop::button>
            </form>
        @endif
    </div>
@endsection
