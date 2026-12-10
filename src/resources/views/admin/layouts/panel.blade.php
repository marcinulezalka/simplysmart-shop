{{-- Layout panelu sklepu /admiro (strefa `shop_admin`) w Material Design 3 panelu polygonu — bez Tailwinda paczki:
arkusze i skrypt panelu polygonu (Panel\PanelAssets: panel.scss, motyw M3, panel.js) i jego klasy `.pg-*` (polygon
docs/panel.md → „Layout”). Górny pasek: przycisk szuflady, nazwa panelu, tryb koloru i rozmiar tekstu (zapis na koncie
przez `shop_admin.account.appearance`), bezpieczeństwo konta, awatar z profilem (gdy strefa ma ekran profilu)
i wylogowanie. Szuflada: sekcje panelu sklepu z Navigation\AdminNavigation (bez sekcji panelu polygonu). Pod tytułem
organizacja, której katalog pokazuje panel, z przełączeniem (partials.organization). Sekcje widoku:
`title` (h1 i <title>), `content`; komunikat wyniku (Http\StatusMessage) i pierwszy błąd walidacji nad treścią. --}}
@inject('themePreference', \Simplysmart\Polygon\View\ColorThemePreference::class)
@inject('fontSizePreference', \Simplysmart\Polygon\View\FontSizePreference::class)
@inject('panelScreen', \Simplysmart\Polygon\Panel\PanelScreen::class)
@inject('adminNavigation', \Simplysmart\Shop\Navigation\AdminNavigation::class)
@php($zone = \Simplysmart\Shop\Providers\ShopAdminServiceProvider::ZONE)
@php($navigation ??= $adminNavigation->groups(request()))
@php($panelAvatar = $panelScreen->avatar())
@php($panelAccountName = $panelScreen->accountName())
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $themePreference->current()->value }}" data-font-size="{{ $fontSizePreference->current()->value }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') — {{ text('shop::layout.admin.title') }}</title>
    @packageAssets('polygon', \Simplysmart\Polygon\Panel\PanelAssets::ENTRIES)
</head>
<body class="pg-body pg-panel">
    <a class="pg-skip-link" href="#pg-panel-content">{{ text('polygon::panel.skip') }}</a>
    <header class="pg-top-app-bar pg-panel__bar" data-pg-panel-bar>
        <button class="pg-panel__menu pg-icon-button" type="button" data-pg-panel-menu aria-controls="pg-panel-nav" aria-expanded="false" aria-label="{{ text('polygon::panel.navigation') }}" title="{{ text('polygon::panel.navigation') }}" hidden><x-polygon::icon name="menu" /></button>
        <a class="pg-panel__brand pg-title-large" href="{{ route($zone . '.' . \Simplysmart\Shop\Navigation\AdminNavigation::DASHBOARD) }}">{{ text('shop::layout.admin.title') }}</a>
        <div class="pg-top-app-bar__actions pg-panel__actions">
            <div class="pg-panel__settings" data-pg-panel-settings @if (Route::has($zone . '.account.appearance')) data-pg-appearance-url="{{ route($zone . '.account.appearance') }}" data-pg-appearance-token="{{ csrf_token() }}" @endif hidden>
                <label class="pg-panel__select">
                    <span class="pg-visually-hidden">{{ text('polygon::documentation.theme') }}</span>
                    <select data-pg-panel-preference="theme" data-pg-panel-cookie="{{ \Simplysmart\Polygon\View\ColorThemePreference::COOKIE }}">
                        @foreach (\Simplysmart\Polygon\Enums\ColorTheme::cases() as $option)
                            <option value="{{ $option->value }}" @selected($option === $themePreference->current())>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="pg-panel__select">
                    <span class="pg-visually-hidden">{{ text('polygon::documentation.font_size') }}</span>
                    <select data-pg-panel-preference="fontSize" data-pg-panel-cookie="{{ \Simplysmart\Polygon\View\FontSizePreference::COOKIE }}">
                        @foreach (\Simplysmart\Polygon\Enums\FontSize::cases() as $option)
                            <option value="{{ $option->value }}" @selected($option === $fontSizePreference->current())>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <a class="pg-icon-button" href="{{ route($zone . '.account.security') }}" aria-label="{{ text('account.security_title') }}" title="{{ text('account.security_title') }}"><x-polygon::icon name="shield" /></a>
            @if (Route::has($zone . '.account.profile'))
                <a class="pg-panel__account" href="{{ route($zone . '.account.profile') }}" title="{{ text('account.profile.title') }}" @if (request()->routeIs($zone . '.account.profile')) aria-current="page" @endif><x-polygon::avatar :initials="$panelAvatar->initials" :photo="$panelAvatar->photo" :color="$panelAvatar->color" :label="text('account.profile.title') . ': ' . $panelAccountName" /></a>
            @endif
            <form method="POST" action="{{ route($zone . '.auth.logout') }}">
                @csrf
                <button class="pg-icon-button" type="submit" aria-label="{{ text('sign_in.sign_out') }}" title="{{ text('sign_in.sign_out') }}"><x-polygon::icon name="logout" /></button>
            </form>
        </div>
    </header>
    <div class="pg-panel__columns">
        <nav class="pg-panel__nav pg-nav-drawer" id="pg-panel-nav" aria-label="{{ text('polygon::panel.navigation') }}">
            @foreach ($navigation as $group => $items)
                <h2 class="pg-nav-drawer__headline">{{ $group }}</h2>
                <ul class="pg-nav-drawer__list">
                    @foreach ($items as $section)
                        <li><a class="pg-nav-drawer__item" href="{{ $section->url }}" @if ($section->current) aria-current="page" @endif><x-polygon::icon :name="$section->item->icon" />{{ $section->item->label }}</a></li>
                    @endforeach
                </ul>
            @endforeach
        </nav>
        <main class="pg-panel__main" id="pg-panel-content" tabindex="-1">
            <h1 class="pg-panel__title pg-headline-medium">@yield('title')</h1>
            @include('shop::admin.partials.organization')
            @if (session(\Simplysmart\Polygon\Http\StatusMessage::KEY))
                <div class="pg-panel__message pg-alert pg-alert--success" role="status"><x-polygon::icon name="check" /><p>{{ session(\Simplysmart\Polygon\Http\StatusMessage::KEY) }}</p></div>
            @endif
            @if ($errors->any())
                <div class="pg-panel__message pg-alert pg-alert--danger" role="alert"><x-polygon::icon name="alert" /><p>{{ $errors->first() }}</p></div>
            @endif
            @yield('content')
        </main>
    </div>
</body>
</html>
