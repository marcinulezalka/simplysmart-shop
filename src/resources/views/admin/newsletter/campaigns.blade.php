{{-- Sekcja „Kampanie” newslettera (Http\Controllers\Admin\NewsletterController::campaigns): nowa kampania i lista
kampanii ze stanem i liczbą wysłanych. $campaigns (LengthAwarePaginator<Models\NewsletterCampaign>), $locales. --}}
@extends('shop::admin.layouts.panel')

@section('title', text('shop::admin.sections.newsletter_campaigns.label'))

@section('content')
    <p class="pg-panel__lead pg-body-large">{{ text('shop::admin.newsletter.lead') }}</p>
    <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('shop_admin.newsletter.campaigns.store') }}">
        @csrf
        <h2 class="pg-card__title">{{ text('shop::admin.newsletter.create') }}</h2>
        @include('shop::admin.newsletter.campaign-fields', ['campaign' => null])
        <p><button class="pg-button" type="submit"><x-polygon::icon name="save" />{{ text('shop::admin.newsletter.save_draft') }}</button></p>
    </form>
    <ul class="pg-panel__entries">
        @foreach ($campaigns as $campaign)
            <li class="pg-panel__entry pg-card pg-card--outlined">
                <div class="pg-panel__entry-head">
                    <div class="pg-panel__entry-text">
                        <h3 class="pg-panel__entry-name pg-title-medium"><a href="{{ route('shop_admin.newsletter.campaigns.edit', ['campaign' => $campaign->token]) }}">{{ $campaign->name }}</a></h3>
                        <p class="pg-panel__entry-meta"><span class="pg-badge">{{ $campaign->status->label() }}</span> <span class="pg-badge">{{ text('shop::admin.newsletter.progress', ['sent' => local_number($campaign->sent), 'recipients' => local_number($campaign->recipients)]) }}</span></p>
                    </div>
                </div>
            </li>
        @endforeach
    </ul>
@endsection
