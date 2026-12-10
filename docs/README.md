# Dokumentacja paczki shop

Pełny plan: dokument „Plan pakietu simplysmart/shop” (Claude Docs). Decyzje, które obowiązują w kodzie, są niżej —
repozytorium jest dla nich źródłem prawdy.

## Etapy

| Etap | Zakres | Stan |
| --- | --- | --- |
| 0 | szkielet, strefy `shop` (Tailwind) i `shop_admin` (`/admiro`, M3 panelu polygonu), deploy `shop` | kod gotowy, czeka wdrożenie |
| 1 | design system z demo2: fonty, ikony, layout, nagłówek, stopka, karta produktu, ekrany logowania | gotowy |
| 2 | katalog: kartoteki, warianty, cechy, kategorie, ceny, galerie, SEO; wyszukiwarka i mega menu w nagłówku | 2a gotowy (schemat, ceny, zdjęcia); 2b-1 gotowy (kategorie, cechy w `/admiro`); 2b-2 produkty, warianty, zdjęcia; 2c witryna |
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
- **Katalog per organizacja:** każda tabela katalogu ma `organization_id`; panel pracuje na bieżącej organizacji
  (`Contracts\CurrentOrganization`), witryna pokaże katalog jednej organizacji z configu (etap 2c).
- **Ceny:** brutto w groszach (PLN), VAT ze słownika polygonu (`locale_tax_rates`), cena przed obniżką i okresy cen
  (`shop_variant_prices`) dla dyrektywy Omnibus — najniższa cena z 30 dni przed obniżką (`Queries\LowestRecentPrice`).
- **Treść wielojęzyczna:** nazwa, slug, opisy i SEO kategorii i produktów w tabelach tłumaczeń (`*_translations`,
  slug unikalny w organizacji i języku); krótkie nazwy cech, ich wartości i teksty alternatywne zdjęć w `json_i18n`.
  Języki: `SHOP_LOCALES` (pierwszy domyślny).
- **Zdjęcia:** `intervention/image` 4 na sterowniku GD (bez Imagicka). Plik jest walidowany przed dekodowaniem (typ,
  rozmiar, wymiary 200–5000 px — ochrona przed bombami dekompresji), obracany według EXIF i kodowany na nowo do WebP
  (400, 800, 1600 px, bez powiększania), co usuwa EXIF; oryginał nie jest zapisywany, zdjęć z adresów URL nie ma (SSRF).
  Link `public/storage` dysku `public` tworzy deploy polygonu (`storage:link`).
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

## Katalog (etap 2a)

| Tabela | Model | Rola |
| --- | --- | --- |
| `shop_categories` | `Models\Category` | drzewo kategorii organizacji (`parent_id`) |
| `shop_category_translations` | `Models\CategoryTranslation` | nazwa, slug, opis, SEO kategorii w języku |
| `shop_features` | `Models\Feature` | cecha (`is_filterable` — filtr witryny, `is_variant_axis` — rozróżnia warianty) |
| `shop_feature_values` | `Models\FeatureValue` | wartość cechy, opcjonalny kolor próbnika |
| `shop_products` | `Models\Product` | kartoteka: VAT, kategoria główna, stan (`Enums\ProductStatus`) |
| `shop_product_translations` | `Models\ProductTranslation` | nazwa, slug, krótki opis, opis, SEO w języku |
| `shop_variants` | `Models\Variant` | SKU, EAN, cena, cena przed obniżką, waga; co najmniej jeden na produkt |
| `shop_variant_prices` | `Models\VariantPrice` | okresy cen wariantu (Omnibus) |
| `shop_product_images` | `Models\ProductImage` | zdjęcie: ścieżka plików WebP, wymiary, wariant, kolejność |

Tabele łączące: `shop_category_product` (kategorie produktu), `shop_feature_value_product` (cechy całego produktu),
`shop_feature_value_variant` (osie wariantów). Wszystkie tabele mają historię.

Logika: `Catalog\VariantPricing` — jedyny zapis ceny (zamyka i otwiera okres), `Queries\LowestRecentPrice` — najniższa
cena z 30 dni przed obniżką, `Catalog\ProductImages` — reguły walidacji, zapis, adresy (`url()`, `srcset()`) i usuwanie
zdjęć, `Catalog\CatalogSettings` — config `shop.catalog` z typami.

## Panel katalogu (etap 2b)

Sekcja „Katalog” panelu `/admiro` działa w bieżącej organizacji konta (`Support\AdminContext`, przełącznik
organizacji pod tytułem ekranu); rekord innej organizacji daje 404. Podgląd wymaga `catalog.view` lub `catalog.manage`,
zmiany — `catalog.manage` (limit 60 żądań na minutę).

| Ekran | Trasa | Logika |
| --- | --- | --- |
| Kategorie | `shop_admin.catalog.categories.*` | `Catalog\CategoryManagement`, drzewo `Queries\CategoryTree` |
| Cechy i wartości | `shop_admin.catalog.features.*`, `shop_admin.catalog.features.values.*` | `Catalog\FeatureManagement`, `Queries\FeatureList` |

Treść w językach sklepu: nazwa robocza jest tylko w panelu, a nazwa, slug i SEO w każdym języku (`Catalog\Slugs` —
slug unikalny w organizacji i języku, z sufiksem `-2`, `-3`…; pusta nazwa języka usuwa jego tłumaczenie). Kategorii nie
da się przenieść pod własną podkategorię ani usunąć, gdy ma podkategorie; usunięcie odpina ją od produktów. Kod cechy
i wartości powstaje z nazwy, jeśli go nie podano; wartości użytej w produkcie lub wariancie (i cechy z taką wartością)
nie da się usunąć. Kwoty w formularzach: `Support\Money` (złote z przecinkiem ↔ grosze).
