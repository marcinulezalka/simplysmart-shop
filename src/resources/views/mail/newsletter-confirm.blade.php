{{-- Potwierdzenie zapisu na newsletter (Mail\NewsletterConfirmMail): przycisk potwierdzenia, informacja o ważności
i o tym, że bez kliknięcia nie wyślemy nic więcej. $subscriber, $confirmUrl. --}}
@extends('shop::mail.layout')

@section('content')
    <p style="margin:0 0 16px;">{{ text_email('shop::newsletter_confirm.lead') }}</p>
    <p style="margin:0 0 20px;"><a href="{{ $confirmUrl }}" style="display:inline-block;padding:12px 20px;border-radius:999px;background:#059669;color:#ffffff;font-weight:700;text-decoration:none;">{{ text_email('shop::newsletter_confirm.action') }}</a></p>
    <p style="margin:0;font-size:13px;color:#6b7280;">{{ text_email('shop::newsletter_confirm.ignore', ['days' => \Simplysmart\Shop\Newsletter\Subscriptions::CONFIRM_DAYS]) }}</p>
@endsection
