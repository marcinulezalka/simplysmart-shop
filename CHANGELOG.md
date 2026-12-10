# Changelog

Format: [Keep a Changelog](https://keepachangelog.com/pl/1.1.0/), wersje: [SemVer](https://semver.org/lang/pl/).

## [Unreleased]

### Added

- Design system strefy `shop` z demo2 (etap 1): fonty Open Sans i Roboto Mono hostowane w paczce (latin i latin-ext),
  ikony Tabler jako SVG z serwera (`Enums\Icon`, `Support\ShopIcons`, wycinek `resources/icons/tabler.json`),
  komponenty `<x-shop::…>` (`icon`, `brand`, `button`, `badge`, `field`, `messages`, `product-card`, `header`, `footer`),
  layouty witryny (`shop::layouts.storefront`) i logowania (`shop::layouts.sign-in`).
- Własne ekrany logowania strefy `shop` w motywie sklepu (`shop::auth.*`, `shop::account.unlock`); panel `/admiro`
  loguje się dalej ekranami polygonu w M3. Panel klienta ma przyciski „Bezpieczeństwo” i „Wyloguj się”.
- Szkielet paczki (etap 0): strefa klientów `shop` i strefa panelu `shop_admin` pod `/admiro` na mechanizmie stref
  polygon (dwa providery, jedna migracja tabel stref), logowanie kodem z e-maila i PIN-em (ekrany polygonu do etapu 1),
  komendy `shop:account:create` i `shop_admin:account:create`, role i uprawnienia panelu w pliku instalacji, temat
  Tailwind z tokenami Emerald & Ink, strony zastępcze witryny (`SHOP_STOREFRONT`), konta klienta i pulpitu panelu,
  testy integracyjne stref.
- Panel `/admiro` (strefa `shop_admin`) w Material Design 3 panelu polygonu, bez Tailwinda: layout
  `shop::admin.layouts.panel` z górnym paskiem, szufladą sekcji (`Navigation\AdminNavigation` na
  `Navigation\ZoneNavigation` polygonu) i pulpitem z kartami sekcji; Tailwind Emerald & Ink zostaje w strefie `shop`.

### Changed

- Pasek boczny panelu grupuje sekcje przez `ZoneNavigation::grouped()` polygonu zamiast własnej pętli.
