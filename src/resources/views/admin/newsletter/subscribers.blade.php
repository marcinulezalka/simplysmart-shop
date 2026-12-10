{{-- Sekcja „Subskrybenci” newslettera (Http\Controllers\Admin\NewsletterController::subscribers): liczby wg stanu,
wyszukiwanie po e-mailu, lista i eksport potwierdzonych do CSV. $subscribers (LengthAwarePaginator
<Models\NewsletterSubscriber>), $counts (stan → liczba), $search. --}}
@extends('shop::admin.layouts.panel')

@section('title', text('shop::admin.sections.newsletter_subscribers.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">
        @foreach (\Simplysmart\Shop\Enums\SubscriberStatus::cases() as $status)
            <span class="pg-badge">{{ $status->label() }}: {{ local_number($counts[$status->value] ?? 0) }}</span>
        @endforeach
        <a class="pg-button pg-button--text" href="{{ route('shop_admin.newsletter.subscribers.export') }}"><x-polygon::icon name="download" />{{ text('shop::admin.newsletter.export') }}</a>
    </p>
    <form class="pg-panel__section pg-panel__fields pg-panel__fields--row" method="GET" action="{{ route('shop_admin.newsletter.subscribers.index') }}" role="search">
        <div class="pg-text-field">
            <input class="pg-text-field__input" id="subscribers-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder=" ">
            <label class="pg-text-field__label" for="subscribers-search">{{ text('shop::newsletter.email') }}</label>
        </div>
        <p><button class="pg-button pg-button--tonal" type="submit"><x-polygon::icon name="search" />{{ text('shop::admin.products.search_action') }}</button></p>
    </form>
    <div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('shop::admin.sections.newsletter_subscribers.label') }}">
        <table class="pg-table">
            <tbody>
                @foreach ($subscribers as $subscriber)
                    <tr>
                        <th scope="row">{{ $subscriber->email }}</th>
                        <td><span class="pg-badge">{{ $subscriber->status->label() }}</span></td>
                        <td>{{ $subscriber->locale }} · {{ $subscriber->source }}</td>
                        <td>{{ $subscriber->confirmed_at === null ? '' : local_date($subscriber->confirmed_at) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
