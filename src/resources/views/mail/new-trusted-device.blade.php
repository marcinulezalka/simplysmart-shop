{{-- Nowe zaufane urządzenie (Mail\NewTrustedDeviceMail polygonu) w wyglądzie sklepu; strefa `shop` ma zaufane urządzenia
wyłączone, szablon jest na wypadek ich włączenia. --}}
@extends('shop::mail.layout')

@section('content')
    <p style="margin:0 0 16px;">{{ text_email('new_trusted_device.greeting', ['name' => $accountName]) }}</p>
    <p style="margin:0 0 16px;">{{ text_email('new_trusted_device.body', ['device' => $deviceName, 'at' => local_date($registeredAt, 'LLL')]) }}</p>
    <p style="margin:0 0 20px;font-size:13px;color:#6b7280;">{{ text_email('new_trusted_device.manage_html') }}</p>
    <a href="{{ $devicesUrl }}" style="display:inline-block;padding:12px 20px;border-radius:999px;background:#059669;color:#ffffff;font-weight:700;text-decoration:none;">{{ text_email('new_trusted_device.manage_action') }}</a>
@endsection
