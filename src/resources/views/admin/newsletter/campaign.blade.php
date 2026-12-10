{{-- Kampania newslettera (Http\Controllers\Admin\NewsletterController::edit): szkic do zmiany, wysyłka testowa, start
wysyłki do potwierdzonych subskrybentów i usunięcie szkicu; po starcie — stan i postęp. $campaign, $locales. --}}
@extends('shop::admin.layouts.panel')

@php($draft = $campaign->status === \Simplysmart\Shop\Enums\CampaignStatus::Draft)

@section('title', $campaign->name)

@section('content')
    <p><a class="pg-button pg-button--text" href="{{ route('shop_admin.newsletter.campaigns.index') }}">{{ text('shop::admin.newsletter.back') }}</a></p>
    <p class="pg-panel__lead pg-body-large"><span class="pg-badge pg-badge--info">{{ $campaign->status->label() }}</span> {{ text('shop::admin.newsletter.progress', ['sent' => local_number($campaign->sent), 'recipients' => local_number($campaign->recipients)]) }}</p>
    @error('campaign')<p class="pg-panel__danger">{{ $message }}</p>@enderror
    @if ($draft)
        <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('shop_admin.newsletter.campaigns.update', ['campaign' => $campaign->token]) }}">
            @csrf
            @method('PUT')
            @include('shop::admin.newsletter.campaign-fields')
            <p><button class="pg-button" type="submit"><x-polygon::icon name="save" />{{ text('shop::admin.newsletter.save_draft') }}</button></p>
        </form>
    @else
        <section class="pg-panel__section pg-card pg-card--outlined"><div>{!! \Simplysmart\Polygon\View\RichText::html($campaign->body) !!}</div></section>
    @endif
    <form class="pg-panel__section pg-panel__fields pg-panel__fields--row" method="POST" action="{{ route('shop_admin.newsletter.campaigns.test', ['campaign' => $campaign->token]) }}">
        @csrf
        <div @class(['pg-text-field', 'pg-text-field--invalid' => $errors->has('email')])>
            <input class="pg-text-field__input" id="campaign-test" type="email" name="email" required maxlength="255" placeholder=" ">
            <label class="pg-text-field__label" for="campaign-test">{{ text('shop::admin.newsletter.test_email') }}</label>
        </div>
        <p><button class="pg-button pg-button--tonal" type="submit">{{ text('shop::admin.newsletter.test') }}</button></p>
    </form>
    @if ($draft)
        <div class="pg-panel__section pg-panel__button-row">
            <form method="POST" action="{{ route('shop_admin.newsletter.campaigns.send', ['campaign' => $campaign->token]) }}">
                @csrf
                <button class="pg-button" type="submit"><x-polygon::icon name="publish" />{{ text('shop::admin.newsletter.send') }}</button>
            </form>
            <form method="POST" action="{{ route('shop_admin.newsletter.campaigns.destroy', ['campaign' => $campaign->token]) }}">
                @csrf
                @method('DELETE')
                <button class="pg-button pg-button--text pg-panel__danger" type="submit"><x-polygon::icon name="delete" />{{ text('shop::admin.actions.delete') }}</button>
            </form>
        </div>
    @endif
@endsection
