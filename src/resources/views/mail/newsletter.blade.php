{{-- Kampania newslettera (Mail\NewsletterMail): treść z Markdown (View\RichText polygonu — bezpieczny HTML) i stopka
z odnośnikiem wypisu (wysyłka testowa — informacja o teście). $campaign, $subscriber, $unsubscribeUrl. --}}
@extends('shop::mail.layout')

@section('content')
    <div style="font-size:15px;line-height:1.6;">{!! \Simplysmart\Polygon\View\RichText::html($campaign->body) !!}</div>
    <p style="margin:24px 0 0;font-size:12px;color:#6b7280;">
        @if ($unsubscribeUrl !== null)
            {{ text_email('shop::newsletter.footer') }} <a href="{{ $unsubscribeUrl }}" style="color:#6b7280;">{{ text_email('shop::newsletter.unsubscribe') }}</a>
        @else
            {{ text_email('shop::newsletter.test') }}
        @endif
    </p>
@endsection
