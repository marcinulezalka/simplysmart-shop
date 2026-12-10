# Dokumentacja paczki shop

Pełny plan: dokument „Plan pakietu simplysmart/shop” (Claude Docs). Decyzje, które obowiązują w kodzie, są niżej —
repozytorium jest dla nich źródłem prawdy.

## Etapy

| Etap | Zakres | Stan |
| --- | --- | --- |
| 0 | szkielet, strefy `shop` (Tailwind) i `shop_admin` (`/admiro`, M3 panelu polygonu), deploy `shop` | kod gotowy, czeka wdrożenie |
| 1 | design system z demo2: fonty, ikony, layout, nagłówek, stopka, karta produktu, ekrany logowania | gotowy |
| 2 | katalog: kartoteki, warianty, cechy, kategorie, ceny, galerie, SEO; wyszukiwarka i mega menu w nagłówku | 2a gotowy (schemat, ceny, zdjęcia); 2b gotowy (kategorie, cechy, produkty z wariantami, cenami i zdjęciami w `/admiro`); 2c gotowy (witryna: kategorie, produkt, wyszukiwarka, mega menu) |
| 3 | magazyn: wpisy, ruchy, mechanizm rezerwacji stanów (bez koszyka) | gotowy (3a: schemat, ruchy, dostępność, rezerwacje; 3b: ekrany „Stany” i „Magazyny” w `/admiro`, dostępność na witrynie) |
| 4 | witryna z sekcji (strony i sekcje w bazie, edytor w `/admiro`), kolumny stopki | gotowy |
| 5 | konta i panel klienta | gotowy |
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
  (`Contracts\CurrentOrganization`), witryna pokazuje katalog jednej organizacji — token w `SHOP_ORGANIZATION`.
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
- **Magazyn:** kilka magazynów w organizacji (stan wariantu na witrynie to suma magazynów sprzedażowych minus rezerwacje,
  które nie wygasły); wariant bez dostępnego stanu jest „Niedostępny”, chyba że ma flagę sprzedaży bez stanu (towar na
  zamówienie). Rezerwacja wygasa po `shop.inventory.reservation_minutes` (30 minut).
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
| `footer` | znak z opisem, kolumny odnośników z panelu (etap 4), kolumna konta, prawa autorskie | `footer` |

Layouty: `shop::layouts.base` (dokument, assety), `shop::layouts.storefront` (nagłówek, treść, stopka),
`shop::layouts.page` (prosta strona z akcjami), `shop::layouts.sign-in` (karta logowania). Ekrany logowania strefy `shop`:
`shop::auth.*` i `shop::account.unlock`; ekran bezpieczeństwa i maile — od etapu 5 też w wyglądzie sklepu.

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
| Produkty (lista, kartoteka) | `shop_admin.catalog.products.index`, `.edit`, `.store`, `.update`, `.destroy` | `Catalog\ProductManagement`, `Queries\ProductList` |
| Warianty | `shop_admin.catalog.products.variants.*` | `Catalog\VariantManagement` (cena przez `Catalog\VariantPricing`) |
| Zdjęcia | `shop_admin.catalog.products.images.*` | `Catalog\ProductImages` |

Treść w językach sklepu: nazwa robocza jest tylko w panelu, a nazwa, slug i SEO w każdym języku (`Catalog\Slugs` —
slug unikalny w organizacji i języku, z sufiksem `-2`, `-3`…; pusta nazwa języka usuwa jego tłumaczenie). Kategorii nie
da się przenieść pod własną podkategorię ani usunąć, gdy ma podkategorie; usunięcie odpina ją od produktów. Kod cechy
i wartości powstaje z nazwy, jeśli go nie podano; wartości użytej w produkcie lub wariancie (i cechy z taką wartością)
nie da się usunąć. Kwoty w formularzach: `Support\Money` (złote z przecinkiem ↔ grosze).

Produkt powstaje od razu z pierwszym wariantem (SKU i cena); w kartotece dochodzą stawka VAT (`Catalog\TaxRateOptions` —
obowiązujące w kraju domyślnym plus dotychczasowa), kategoria główna (zawsze też w `shop_category_product`) i dodatkowe,
wartości cech opisujących cały produkt, stan (`Enums\ProductStatus`) i treść z opisem w Markdown. Wariant ma po jednej
wartości każdej cechy rozróżniającej (nazwa robocza z wartości, np. „M / czarny”), cenę przed obniżką wyższą od ceny,
a panel pokazuje przy obniżce najniższą cenę z 30 dni. Ostatniego wariantu nie da się usunąć; zdjęcia usuniętego wariantu
wracają do całego produktu. Usunięcie produktu jest miękkie. SKU jest unikalne w organizacji także wśród usuniętych.

## Witryna katalogu (etap 2c)

Przy `SHOP_STOREFRONT=true` (`routes/root.php`, grupa `web`) witryna pokazuje katalog organizacji o tokenie
`SHOP_ORGANIZATION` (`Storefront\StorefrontContext`; bez niej strony katalogu dają 404, a nagłówek nie ma menu) w języku
aplikacji, jeśli jest w `SHOP_LOCALES`, inaczej w domyślnym. Wszystko renderuje serwer, bez JavaScriptu.

| Strona | Trasa | Logika |
| --- | --- | --- |
| Kategoria | `shop.storefront.category` (`/kategoria/{slug}`) | `Queries\StorefrontCategories`, `Queries\StorefrontProducts` |
| Wyszukiwanie | `shop.storefront.search` (`/szukaj?q=`) | `Queries\StorefrontProducts` (nazwa w językach sklepu, SKU) |
| Produkt | `shop.storefront.product` (`/produkt/{slug}?wariant=`) | `Storefront\VariantOptions`, `Queries\LowestRecentPrice` |

Na witrynie są tylko produkty opublikowane, włączone i z włączonym wariantem oraz kategorie włączone z treścią
(ukryta kategoria ukrywa gałąź). Lista kategorii obejmuje podkategorie; filtry (`f[]`) to wartości cech filtrowalnych
produktu albo jego wariantów (w cesze — dowolna, między cechami — wszystkie), sortowanie (`sort`) po nazwie, cenie
najtańszego wariantu albo dacie dodania; strony z frazą lub filtrami mają `noindex`. Strona produktu startuje od
najtańszego wariantu, a wartości cech rozróżniających są odnośnikami do najbliższego wariantu. Przy obniżce pokazuje
najniższą cenę z 30 dni, a opis z Markdown renderuje `View\RichText` polygonu. Nagłówek (`View\Composers\StorefrontHeaderComposer`) ma
wyszukiwarkę i menu kategorii z mega menu (trzy poziomy, CSS `group-hover` / `group-focus-within`). Próbniki kolorów
to SVG z atrybutem `fill`, bo CSP nie pozwala na style inline. Slug działa w języku witryny i w domyślnym.

## Magazyn (etap 3)

| Tabela | Model | Rola |
| --- | --- | --- |
| `shop_warehouses` | `Models\Warehouse` | magazyn organizacji: kod, sprzedażowy (`is_sellable`), domyślny |
| `shop_stock_levels` | `Models\StockLevel` | stan wariantu w magazynie (suma ruchów) |
| `shop_stock_movements` | `Models\StockMovement` | dziennik ruchów (`Enums\StockMovementType`) ze stanem po ruchu |
| `shop_stock_reservations` | `Models\StockReservation` | rezerwacje dostępnego stanu: posiadacz, ilość, termin |

Logika:
- `Inventory\StockMovements` — jedyny zapis stanu. Ruch odbywa się w transakcji z blokadą wiersza stanu, a stan nie
  spada poniżej zera (wyjątek: sprzedaż wariantu z `allow_backorder`). Przesunięcie to para ruchów ze wspólnym
  `transfer_key`.
- `Queries\StockAvailability` — stan, rezerwacje i dostępność, także zbiorczo.
- `Inventory\Reservations` — rezerwacja ustawia ilość posiadacza i jest szeregowana blokadą wiersza wariantu. Są też
  odnowienie terminu i zwolnienie.
- `Inventory\Warehouses` — magazyn domyślny „Magazyn główny” (`MAIN`) tworzy się przy pierwszym użyciu. Usunąć można
  tylko pusty magazyn, który nie jest domyślny.

Wygasłe rezerwacje usuwa `shop:reservations:prune` co 5 minut (harmonogram, polygon-cron).

Panel `/admiro`, grupa „Magazyn”:
- **Stany** (`shop_admin.inventory.stock.*`): `inventory.view` pokazuje warianty ze stanem w każdym magazynie,
  rezerwacje i dostępne sztuki. Karta wariantu ma dziennik ostatnich 100 ruchów. `inventory.manage` dokłada ruch
  (przyjęcie, wydanie, korektę do policzonego stanu) i przesunięcie; za mało towaru wraca jako błąd ilości.
- **Magazyny** (`shop_admin.inventory.warehouses.*`).
- Flaga `allow_backorder` jest w formularzu wariantu kartoteki.

Na witrynie:
- Karta produktu bez wariantu, który można kupić, ma odznakę „Niedostępny”. Cena karty to cena najtańszego wariantu,
  który można kupić.
- Strona produktu startuje od najtańszego wariantu, który można kupić, i pokazuje „Dostępny”, „Na zamówienie” albo
  „Niedostępny”. Niedostępne wartości cech są przekreślone.

## Witryna z sekcji (etap 4)

| Tabela | Model | Rola |
| --- | --- | --- |
| `shop_pages` | `Models\Page` | strona witryny: nazwa robocza, publikacja (`is_active`), strona główna (`is_default`, jedna w organizacji) |
| `shop_page_translations` | `Models\PageTranslation` | tytuł, slug (unikalny w organizacji i języku), wstęp, SEO w języku |
| `shop_page_sections` | `Models\PageSection` | sekcja: rodzaj, wygląd, kategoria, liczba pozycji, sortowanie, adres przycisku, teksty w `content`, wyróżniki w `items` |
| `shop_footer_columns` | `Models\FooterColumn` | kolumna stopki z nagłówkiem w `json_i18n` |
| `shop_footer_links` | `Models\FooterLink` | odnośnik kolumny: etykieta w `json_i18n`, strona witryny albo adres |

Rodzaje sekcji (`Enums\SectionType`, widok `shop::storefront.sections.<rodzaj>`):

| Rodzaj | Pokazuje | Znika, gdy |
| --- | --- | --- |
| `hero`, `promo` | nagłówek, tekst, przycisk na tle według `Enums\SectionStyle` | brak nagłówka |
| `category-tiles` | podkategorie wybranej kategorii albo kategorie główne | kategoria ukryta albo brak kafli |
| `product-grid` | karty produktów kategorii (z podkategoriami) albo katalogu, sortowanie domyślnie „nowości” | kategoria ukryta albo brak produktów |
| `trust-bar` | wyróżniki: ikona (`Icon::sectionItems()`), tytuł, podpis | brak wyróżnika z tytułem |
| `rich-text` | nagłówek i tekst z Markdown (`View\RichText` polygonu) | brak nagłówka i tekstu |

Logika:
- `Website\PageManagement` — zapis strony z treścią (`Catalog\TranslationSync`, jak kategorie) i jedną stroną główną.
  Strony głównej nie da się usunąć; usunięcie strony zabiera jej odnośniki stopki.
- `Website\SectionManagement` — sekcja trafia na koniec strony, przesunięcie zamienia ją z sąsiadem.
- `Website\FooterManagement` — kolumny i odnośniki (odnośnik ze stroną nie zapisuje adresu).
- Witryna: `Http\Controllers\Storefront\PageController` (`shop.storefront.home`, `shop.storefront.page`),
  `Queries\StorefrontPages` (tylko opublikowane strony z treścią), `Storefront\SectionBlocks` (sekcje do widoku),
  `Queries\StorefrontFooter` z `View\Composers\StorefrontFooterComposer`.
- Teksty sekcji, kolumn i odnośników są w języku witryny, a bez niego w domyślnym. Adres przycisku i odnośnika to ścieżka
  w sklepie (bez `//`) albo `http(s)://…` (`AdminFormRequest::LINK_PATTERN`) — bez `javascript:`. Przycisk kafli
  i produktów bez adresu prowadzi do kategorii.

Panel `/admiro`, grupa „Witryna” — tylko `website.manage` (role `content`, `manager`, `owner`):
- **Strony** (`shop_admin.website.pages.*`): lista i dodanie strony, ekran strony z ustawieniami, treścią w językach
  i sekcjami (`shop_admin.website.pages.sections.*`: dodanie, zmiana, „W górę” / „W dół”, usunięcie). Formularz sekcji
  jest wspólny dla rodzajów; podpowiedź pod rodzajem mówi, których pól używa. Baner i promocja wymagają nagłówka
  w języku domyślnym.
- **Stopka** (`shop_admin.website.footer.*`): kolumny z odnośnikami do stron witryny albo adresów. Kolumna konta
  klienta i prawa autorskie są stałe.

## Konta klientów (etap 5)

Logowanie strefy `shop` zawsze wymaga kodu z e-maila i PIN-u: zaufane urządzenia są wyłączone w configu strefy
(`shop.zone.auth.trusted_devices.enabled = false`), więc kod przychodzi przy każdym logowaniu.

| Tabela | Model | Rola |
| --- | --- | --- |
| `shop_accounts` (polygon) | `Models\ShopAccount` | konto klienta; paczka dokłada `phone` i `terms_accepted_at` |
| `shop_addresses` | `Models\CustomerAddress` | adres z książki: odbiorca, firma z NIP-em, ulica, kod, miasto, kraj (`locale_countries`), telefon, domyślny do dostawy i do faktury |

Rejestracja (`shop.register`, `/sklep/rejestracja`, trasa publiczna strefy z limitem 10 żądań na minutę):
- Formularz ma imię i nazwisko, e-mail i zgodę na regulamin z polityką prywatności. Odnośniki daje `Customers\LegalLinks`:
  regulamin to strona witryny o slugu `SHOP_TERMS_PAGE`, polityka prywatności — `polygon.legal.show`.
- `Customers\RegisterCustomer` zakłada konto tylko dla nowego adresu (`CreateZoneAccount` polygonu, czas akceptacji
  regulaminu). Potem dla każdego adresu rusza zwykłe logowanie (`StartSignIn`): kod z e-maila, ustawienie PIN-u, pulpit.
  Zajęty adres dostaje ten sam następny krok i nie zmienia konta, więc formularz nie zdradza, czy konto istnieje.
- Bot złapany pułapką formularza nie zakłada konta.

Panel klienta (`routes/shop/zone.php`, layout `shop::layouts.account` z menu konta):

| Ekran | Trasa | Logika |
| --- | --- | --- |
| Pulpit | `shop.dashboard` (`/sklep/konto`) | dane konta, adresy domyślne |
| Profil | `shop.profile.*` | imię i nazwisko, telefon; e-mail (login) tylko do odczytu |
| Adresy | `shop.addresses.*` | `Customers\AddressBook` (najwyżej 20 adresów), kraje `Customers\CountryOptions` |
| Bezpieczeństwo | `shop.account.security` (polygon) | widok `shop::account.security` |

Książka adresów:
- Konto ma jeden adres domyślny do dostawy i jeden do faktury. Pierwszy adres dostaje obie role, a po usunięciu
  domyślnego rolę przejmuje najstarszy pozostały.
- Firma i NIP idą w parze. W Polsce NIP przechodzi kontrolę sumy (`Support\TaxId`) i jest zapisywany jako 10 cyfr;
  poza Polską przyjmowany jest numer VAT z liter i cyfr. Danych nie pobieramy z GUS ani VIES.
- Kod pocztowy kraju z `CountryOptions::POSTAL_PATTERNS` (Polska: `00-000`) jest sprawdzany formatem.

Maile strefy (`shop::mail.*`): layout w kolorach sklepu i szablony maili polygonu (kod logowania, kod bezpieczeństwa,
zmiana i reset PIN-u, blokada konta, ponowne użycie tokenu i nowe zaufane urządzenie).
