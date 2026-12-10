{{-- Layout maili strefy `shop` (zone.mail.views `shop::mail`, Mail\ZoneMailable polygonu) w kolorach Emerald & Ink:
tabela ze stylami inline (klienty poczty nie czytają <style>), znak sklepu z kropką akcentu (albo logo organizacji —
$mailLogo), karta treści (@section('content')) i stopka „wysłano automatycznie”. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="margin:0;padding:0;background:#f3f4f6;color:#111827;font-family:'Open Sans',system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;line-height:1.55;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;">
                    <tr>
                        @if (($mailLogo ?? null) instanceof \Simplysmart\Polygon\Mail\MailLogo)
                            <td style="padding:0 0 20px;text-align:center;"><img src="{{ $mailLogo->source($message ?? null) }}" alt="{{ $mailLogo->name }}" height="48" style="display:inline-block;max-width:240px;height:48px;width:auto;border:0;"></td>
                        @else
                            <td style="padding:0 0 20px;text-align:center;font-size:24px;font-weight:800;letter-spacing:-0.02em;color:#111827;">{{ text('shop::layout.name') }}<span style="color:#c31432;">.</span></td>
                        @endif
                    </tr>
                    <tr>
                        <td style="padding:32px;background:#ffffff;border:1px solid #e5e7eb;border-radius:24px;font-size:15px;">
                            @yield('content')
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 0 0;text-align:center;font-size:12px;color:#6b7280;">{{ text_email('layout.automatic') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
