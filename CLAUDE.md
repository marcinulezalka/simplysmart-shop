# simplysmart/shop

Publiczna paczka sklepu na mechanizmie stref `simplysmart/polygon` (`../polygon/docs/strefy.md`). Opis: `README.md`,
plan etapów: `docs/README.md`.

## Granice paczki

- **Prefiksy:** strefy `shop` (klienci) i `shop_admin` (panel `/admiro`); tabele `shop_*`, trasy `shop.*` /
  `shop_admin.*`, config `shop.*`, komendy `shop:*` / `shop_admin:*`, widoki i teksty `shop::`, klasy CSS `.sh-*`.
- **Mechanizmy ogólne są w polygonie** (logowanie, uprawnienia, słowniki, organizacje, kontrahenci, faktury, assety):
  tu tylko config stref, modele, migracje, plik instalacji, trasy, widoki, teksty i logika sklepu. Nie kopiuj klas
  polygonu; brakujący mechanizm dodaj w polygonie (ogólnie, bez nazwy sklepu).
- **Warstwy jak w polygonie:** Kontroler → Form Request → Action / Query → DTO → widok; model czysty, relacje w traitach.
  Rozszerzenia przez rejestry i kontrakty w `Contracts\` (sekcje stron, bramki płatności, kurierzy, reguły rabatów).
- **Migracje bez danych:** schemat w migracjach, dane referencyjne w seederach dopisanych do `PackageSeeders`.
- **Układ paczki:** klasy w `src/app/`, zasoby w `src/{config,database,lang,public,resources,routes}`; ścieżki od
  `ShopServiceProvider::ROOT`.
- **Style per strefa:** strefa `shop` (witryna, panel klienta) — Tailwind (świadomy wyjątek od zasady SCSS projektu)
  z tokenami Emerald & Ink w `src/resources/css/app.css`, build Vite do commitowanego `src/public/build/` (`npm run build`
  w projekcie), widoki przez `@packageAssets('shop', …)`. Strefa `shop_admin` (`/admiro`) — Material Design 3 jak panel
  polygonu, bez Tailwinda: layout `shop::admin.layouts.panel` z arkuszami i klasami `.pg-*` polygonu
  (`@packageAssets('polygon', Panel\PanelAssets::ENTRIES)`, tokeny M3 `--md-sys-*`), szuflada z
  `Navigation\AdminNavigation` (`Navigation\ZoneNavigation` polygonu). Assetów `shop` w panelu nie ładuj.
- **Design system strefy `shop`** (etap 1, `docs/README.md` → „Design system”): komponenty `<x-shop::…>` w
  `src/resources/views/components` — nowe widoki składaj z nich, nie z surowych klas demo2. Ikony tylko z `Enums\Icon`
  (nowa: przypadek w enumie, potem `php artisan polygon:icons:subset` z wszystkimi ikonami enuma); fonty z
  `src/resources/fonts`, bez CDN.
- **Witryna na `/`** tylko przy `SHOP_STOREFRONT=true` — wszystkie środowiska projektu dostają tę samą paczkę.

## Bramki

PHP ^8.4 (bez składni 8.5), `declare(strict_types=1);`, nagłówek licencji z `pint.json`, PER (Pint). `composer check`
(Pint, PHPStan max) w paczce; testy `tests/Integration` uruchamia projekt
(`php artisan test --compact vendor/simplysmart/shop/tests/Integration/<plik>`).

**Język:** docs, CHANGELOG, PHPDoc i commity po polsku; identyfikatory po angielsku.
