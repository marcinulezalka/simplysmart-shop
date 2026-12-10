# Dokumentacja paczki shop

Pełny plan: dokument „Plan pakietu simplysmart/shop” (Claude Docs). Decyzje, które obowiązują w kodzie, są niżej —
repozytorium jest dla nich źródłem prawdy.

## Etapy

| Etap | Zakres | Stan |
| --- | --- | --- |
| 0 | szkielet, strefy `shop` (Tailwind) i `shop_admin` (`/admiro`, M3 panelu polygonu), deploy `shop` | kod gotowy, czeka wdrożenie |
| 1 | design system z demo2: fonty, ikony, layout, nagłówek, stopka, karta produktu, ekrany logowania | gotowy |
| 2 | katalog: kartoteki, warianty, cechy, kategorie, ceny, galerie, SEO; wyszukiwarka i mega menu w nagłówku | — |
| 3 | magazyn: wpisy, ruchy, mechanizm rezerwacji stanów (bez koszyka) | — |
| 4 | witryna z sekcji (strony i sekcje w bazie, edytor w `/admiro`), kolumny stopki | — |
| 5 | konta i panel klienta | — |
| 6 | koszyk (z rezerwacjami z etapu 3), zamówienia, kody rabatowe | — |
| 7 | płatności Tpay | — |
| 8 | dostawy per kraj i płatność: InPost, Polkurier, Apaczka | — |
| 9 | faktury przez polygon i Fakturownię | — |
| 10 | zwroty, sygnalista, newsletter, feedy | — |

Rezerwacje: etap 3 daje sam mechanizm (rezerwacja stanu, zwolnienie, wygaśnięcie), a koszyk z etapu 6 jest jego
pierwszym użytkownikiem. Dzięki temu magazyn nie zależy od koszyka.

## Decyzje

- **Wygląd strefy `shop`:** WebeShop Design System 2.0 „Emerald & Ink” na Tailwindzie 4 — świadomy wyjątek od zasady SCSS.
  Panel `/admiro` (strefa `shop_admin`, także jego logowanie) to Material Design 3 panelu polygonu, bez Tailwinda.
- **Źródło design systemu:** demo2 — statyczny prototyp witryny (Laravel, Tailwind 3, Alpine) w `/var/www/webeshop-demo2`,
  poza repozytorium. Z niego pochodzą tokeny (`tailwind.config.js` → `@theme` w `src/resources/css/app.css`), komponenty
  (`resources/views/components`) i ekrany (`resources/views/pages`). Paczka przenosi je etapami, nie kopiuje 1:1.
- **Ikony:** Tabler (jak demo2), ale zgodnie z polygonem (`docs/ikony.md`) — wycinek Iconify JSON w paczce
  (`Enums\Icon`, `src/resources/icons/tabler.json`) składany na serwerze jako SVG (`Support\ShopIcons`), bez webfontu
  i bez zapytań do API Iconify.
- **Fonty:** Open Sans (400–800) i Roboto Mono (400, 700) hostowane w paczce (`src/resources/fonts`, OFL 1.1, latin
  i latin-ext), bez CDN.
- **Bez Alpine:** interakcje demo2 (mega menu, szuflada koszyka) wejdą z etapami 2 i 6 jako mały JS paczki.
- **Witryna na `/`** tylko przy `SHOP_STOREFRONT=true` — wszystkie środowiska projektu dostają tę samą paczkę.

## Design system (etap 1)

Komponenty Blade `<x-shop::…>` w `src/resources/views/components`:

| Komponent | Rola | Odpowiednik w demo2 |
| --- | --- | --- |
| `icon` | ikona Tabler z `Enums\Icon` (`:icon="Icon::User"`) | `<i class="ti ti-…">` |
| `brand` | znak sklepu z kropką akcentu (`:inverse` na ciemnym tle) | logo w nagłówku i stopce |
| `button` | pigułka `primary` / `secondary`, `sm` / `md` / `lg`, `block`, `href` → link | `button` |
| `badge` | odznaka w tonie `brand`, `accent`, `success`, `danger`, `warning`, `neutral`, `solid` | `badge` |
| `field` | etykieta, pole `.sh-field`, błąd walidacji przy polu | `.fld` |
| `messages` | komunikat statusu i błędy spoza pól | — |
| `product-card` | zdjęcie 4:5 (albo zastępcze), odznaka, nazwa, opis, cena i cena przekreślona | `product-card` |
| `header` | przyklejony nagłówek: znak, link konta | `header` (bez wyszukiwarki, mega menu i koszyka) |
| `footer` | znak z opisem, kolumna konta, prawa autorskie | `footer` (kolumny sklepu i pomocy w etapie 4) |

Layouty: `shop::layouts.base` (dokument, assety), `shop::layouts.storefront` (nagłówek, treść, stopka),
`shop::layouts.page` (prosta strona z akcjami), `shop::layouts.sign-in` (karta logowania). Ekrany logowania strefy `shop`:
`shop::auth.*` i `shop::account.unlock`; ekran bezpieczeństwa konta i maile zostają przy polygonie do etapu 5.
