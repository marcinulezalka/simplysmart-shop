{{-- Szkielet strony strefy `shop` (witryna, panel klienta, logowanie; panel /admiro — shop::admin.layouts.panel w M3):
temat Tailwind z tokenami Emerald & Ink i fontami paczki (Support\ShopAssets). Sekcje: `title`, `body`; stos `head`. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('title')@yield('title') · @endif{{ text('shop::layout.name') }}</title>
    @packageAssets('shop', \Simplysmart\Shop\Support\ShopAssets::ENTRIES)
    @stack('head')
</head>
<body class="min-h-dvh bg-surface-1 font-sans text-ink-900 antialiased">
    @yield('body')
</body>
</html>
