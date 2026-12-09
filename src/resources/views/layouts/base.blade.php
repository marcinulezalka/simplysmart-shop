{{-- Szkielet strony strefy `shop` (witryna, panel klienta; panel /admiro — shop::admin.layouts.panel w M3): temat Tailwind z tokenami Emerald & Ink
(Support\ShopAssets). Tytuł: @section('title'), treść: @section('body'). Etap 1 dokłada nagłówek, stopkę i fonty. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ text('shop::layout.name') }}</title>
    @packageAssets('shop', \Simplysmart\Shop\Support\ShopAssets::ENTRIES)
</head>
<body class="min-h-dvh bg-surface-1 font-sans text-ink-900 antialiased">
    @yield('body')
</body>
</html>
