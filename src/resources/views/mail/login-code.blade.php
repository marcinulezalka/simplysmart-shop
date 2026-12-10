{{-- Kod logowania strefy `shop` (Mail\LoginCodeMail polygonu): kod w zielonym polu, ważność, ostrzeżenie. --}}
@extends('shop::mail.layout')

@section('content')
    <p style="margin:0 0 16px;">{{ text_email('login_code.greeting', ['name' => $accountName]) }}</p>
    <p style="margin:0 0 8px;">{{ text_email('login_code.code_label') }}</p>
    <p style="margin:0 0 20px;padding:16px;border-radius:16px;background:#ecfdf5;font-family:'Roboto Mono',ui-monospace,SFMono-Regular,Consolas,monospace;font-size:30px;font-weight:700;letter-spacing:0.3em;color:#059669;text-align:center;">{{ $code }}</p>
    <p style="margin:0 0 16px;">{{ text_email('login_code.valid', ['minutes' => $validForMinutes]) }}</p>
    <p style="margin:0;font-size:13px;color:#6b7280;">{{ text_email('login_code.ignore') }}</p>
@endsection
