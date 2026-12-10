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
| 6 | koszyk (z rezerwacjami z etapu 3), zamówienia, kody rabatowe | gotowy |
| 7 | płatności Tpay | gotowy (do sprawdzenia na sandboksie Tpay) |
| 8 | dostawy per kraj i płatność: InPost, Polkurier, Apaczka | gotowy (do sprawdzenia na sandboksach przewoźników) |
| 9 | faktury przez polygon i Fakturownię | gotowy (do sprawdzenia na koncie testowym Fakturowni) |
| 10 | zwroty, sygnalista, newsletter, feedy | gotowy (10a zwroty, 10b sygnalista, 10c newsletter, 10d feedy) |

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

Przy `SHOP_STOREFRONT=true` (`routes/root.php`, od etapu 6 w grupie middleware strefy `shop`) witryna pokazuje katalog organizacji o tokenie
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

## Koszyk, zamówienia i kody rabatowe (etap 6)

Witryna (`routes/root.php`) działa w grupie middleware strefy `shop` (`ZoneMiddlewareRegistrar::group()`), a nie
w `web`. Dzięki temu koszyk i zamówienie mają tę samą sesję, token CSRF i zalogowanego klienta co ekrany konta.

| Tabela | Model | Rola |
| --- | --- | --- |
| `shop_variants.safety_stock` | `Models\Variant` | bufor bezpieczeństwa wariantu (null — `shop.inventory.safety_stock`, env `SHOP_SAFETY_STOCK`) |
| `shop_discount_codes` | `Models\DiscountCode` | kod organizacji: procent, kwota albo darmowa dostawa, próg wartości produktów, okres ważności |
| `shop_carts`, `shop_cart_items` | `Models\Cart`, `Models\CartItem` | koszyk (token w sesji, konto klienta, kod) i pozycje (wariant, ilość) |
| `shop_orders`, `shop_order_items` | `Models\Order`, `Models\OrderItem` | zamówienie z kopią adresów i pozycji z chwili złożenia |
| `shop_order_counters` | `Models\OrderCounter` | ostatni numer zamówienia organizacji w roku |

Dostępność (`Queries\StockAvailability`) to stan magazynów sprzedażowych minus żywe rezerwacje minus bufor
bezpieczeństwa. Bufor to sztuki, których witryna nie sprzeda, choć stan je ma: zapas na wyrównania integracji i błędy
inwentaryzacji. Koszyk i blokady działają na dostępności, a stan magazynu zmieniają tylko ruchy. Panel pokazuje bufor
na ekranie „Stany” i ustawia go w formularzu wariantu.

Koszyk (`Cart\*`):
- `Cart\CurrentCart` trzyma token koszyka w sesji strefy. Zalogowany klient dostaje swój ostatni koszyk także w nowej
  sesji, a koszyk gościa po zalogowaniu przechodzi na jego konto.
- `Cart\ShoppingCart` zapisuje każdą ilość jako rezerwację pod kluczem `cart:<id>` (`Inventory\Reservations`), od
  dodania do koszyka. Ilość ponad dostępną wraca z błędem i liczbą dostępnych sztuk.
- Każda wizyta w koszyku i przejście do zamówienia (`refresh()`) odnawia rezerwacje na 30 minut. Ilości, których już nie
  ma, zmniejsza do dostępnych, a pozycje wycofane z witryny usuwa.
- `Cart\CartSummaries` liczy kwoty brutto w groszach z bieżących cen wariantów, razem z wynikiem kodu rabatowego.
- Porzucone koszyki (bez zmian dłużej niż `shop.cart.lifetime_days`, domyślnie 30 dni) usuwa codziennie
  `shop:carts:prune`.

Kody rabatowe (`Discounts\DiscountCodes`):
- Kod działa, gdy jest włączony, mieści się w okresie ważności i wartość produktów osiąga próg.
- Procent jest zaokrąglany do grosza. Kwota nie przekracza wartości produktów. Darmowa dostawa ustawia
  `free_shipping` zamówienia (koszt dostawy liczy etap 8).
- Kod, który teraz nie działa, zostaje w koszyku z powodem (np. „działa od 600,00 zł”).
- Kody nie mają limitu użyć ani zawężenia do kategorii.

Zamówienie (`Orders\PlaceOrder`):
1. Rezerwacje są odnawiane poza transakcją. Jeśli ilości się zmieniły, klient wraca do koszyka i widzi poprawione ilości.
2. W jednej transakcji:
   - koszyk jest blokowany (podwójne kliknięcie nie złoży dwóch zamówień), a rezerwacje odnawiane ponownie;
   - zamówienie dostaje kolejny numer `RRRR/NNNNNN` (`Orders\OrderNumbers`, blokada licznika);
   - pozycje są kopiowane razem z nazwą, SKU, ceną i stawką VAT;
   - stan schodzi ruchami „Sprzedaż” z numerem zamówienia (`Orders\OrderStock`): z magazynów sprzedażowych, najpierw
     z domyślnego. Brakujące sztuki wariantu na zamówienie idą w minus.
   - rezerwacje są zwalniane, a koszyk usuwany.
3. Potwierdzenie `Mail\OrderPlacedMail` (`shop::mail.order-placed`) trafia do kolejki.

Gość podaje e-mail, a zalogowany klient zamawia na e-mail konta, z adresami domyślnymi z książki adresów. Adres
sprawdza `Customers\AddressRules`, ten sam co w książce adresów. Dane do faktury są domyślnie takie same jak adres
dostawy. Dostawa i płatność dochodzą w etapach 7–8.

| Ekran | Trasa | Logika |
| --- | --- | --- |
| Koszyk | `shop.storefront.cart*` (`/koszyk`) | `Http\Controllers\Storefront\CartController` |
| Zamówienie | `shop.storefront.checkout*` (`/zamowienie`) | `CheckoutController`; podziękowanie tylko w sesji zamówienia |
| Zamówienia klienta | `shop.orders.*` (`/sklep/konto/zamowienia`) | `Http\Controllers\Account\OrderController`, `Queries\OrderList` |
| Panel: Zamówienia | `shop_admin.orders.*` | podgląd `orders.view`; zmiana stanu i anulowanie `orders.manage` (`Orders\OrderStatuses`) |
| Panel: Kody rabatowe | `shop_admin.promotions.codes.*` | `promotions.manage`, `Discounts\DiscountCodeManagement` |

Stany zamówienia (`Enums\OrderStatus`):
- Złożone → w realizacji → zrealizowane.
- Złożone albo w realizacji można anulować. Anulowanie pod blokadą zamówienia oddaje każdą sprzedaż do tego samego
  magazynu ruchem „Zwrot z anulowanego zamówienia”, więc towar nie wraca dwa razy.

## Płatności Tpay (etap 7)

Klucze Tpay są w osobnym pliku `.env.payments` obok `.env` (nazwa w `SHOP_PAYMENTS_ENV`). Plik nie trafia do
repozytorium (`.gitignore` projektu: `.env.*`), a na serwer kopiuje się go ręcznie, tak jak `.env`.
`Payments\PaymentEnvironment` czyta go do tablicy, więc wartości nie trafiają do zmiennych procesu. Bez kompletu kluczy
zamówienia nie mają płatności online (jak w etapie 6).

```dotenv
TPAY_CLIENT_ID=...
TPAY_CLIENT_SECRET=...
# Kod bezpieczeństwa powiadomień (panel Tpay → Ustawienia → Powiadomienia)
TPAY_SECURITY_CODE=...
# true — sandbox (openapi.sandbox.tpay.com), false — produkcja (api.tpay.com)
TPAY_SANDBOX=false
```

| Tabela | Model | Rola |
| --- | --- | --- |
| `shop_payments` | `Models\Payment` | próba zapłaty: `token` (w Tpay `hiddenDescription`, w powiadomieniu `tr_crc`), stan, id i tytuł transakcji, kwota, adres płatności, czas opłacenia i zwrotu |
| `shop_orders.paid_at`, `payment_due_at` | `Models\Order` | czas opłacenia i termin płatności (`shop.payments.cancel_after_hours`, domyślnie 24 h) |

Przebieg:
1. Złożenie zamówienia przekierowuje na podpisany adres `shop.storefront.payment` (`/zamowienie/{token}/platnosc`,
   ważny do terminu płatności). `Payments\OrderPayments::start()` tworzy płatność i transakcję Tpay
   (`Payments\Tpay\TpayGateway`), a klient trafia na stronę płatności Tpay, gdzie wybiera przelew, BLIK albo kartę.
2. Tpay wraca na podpisane podziękowanie (`shop.storefront.checkout.thanks`, ważne 30 dni). Przycisk „Zapłać” widać
   tam, w panelu klienta i w mailu z potwierdzeniem, dopóki zamówienie można opłacić.
3. Powiadomienie `POST /platnosci/tpay` (`shop.storefront.payment.notify`, bez sesji i CSRF) przechodzi dwie kontrole:
   - podpis JWS z nagłówka `X-JWS-Signature`, sprawdzany przez `Payments\Tpay\TpaySignature`: certyfikat tylko
     z domeny `secure.tpay.com` / `secure.sandbox.tpay.com`, podpisany certyfikatem głównym `tpay-jws-root.pem`, RS256;
   - sumę `md5sum` z kodem bezpieczeństwa.
4. Gdy kwota się zgadza, zamówienie dostaje `paid_at`. Powtórzone powiadomienie niczego nie zmienia, a złe dostaje 400
   i wpis w logu.

Anulowanie (`Orders\OrderStatuses`):
- `shop:orders:cancel-unpaid` co 15 minut anuluje nieopłacone zamówienia po terminie. Towar wraca do magazynów,
  a kupujący dostaje `Mail\OrderCancelledMail`.
- Anulowanie opłaconego zamówienia w panelu zleca pełny zwrot w Tpay (`POST /transactions/{id}/refunds`). Odmowa
  Tpay zostawia płatność w stanie „zwrot nieudany”, a panel prosi o ręczny zwrot w Tpay.
- Płatność, która przyjdzie za zamówienie już anulowane, jest od razu zwracana.

Do potwierdzenia na sandboksie Tpay: dokumentacja API (docs-api.tpay.com) jest niedostępna dla narzędzi automatycznych,
więc pola API pochodzą z oficjalnego SDK `tpay-com/tpay-openapi-php`. Do sprawdzenia:
- czy odpowiedź `POST /transactions` zawiera `transactionId` i `title` (pewne jest tylko `transactionPaymentUrl`);
- czy zwrot przyjmuje `transactionId`.

## Dostawy (etap 8)

| Tabela | Model | Rola |
| --- | --- | --- |
| `shop_shipping_methods` | `Models\ShippingMethod` | metoda: nazwa w językach, przewoźnik (`Enums\ShippingCarrier`) i usługa, punkt odbioru, pobranie z dopłatą, darmowa od kwoty, domyślna paczka |
| `shop_shipping_rates` | `Models\ShippingRate` | cena metody w kraju z progiem wagowym (gramy; null — bez górnej granicy) |
| `shop_shipments` | `Models\Shipment` | przesyłka u przewoźnika: identyfikator, numer i adres śledzenia, stan, etykieta PDF |
| `shop_orders` (nowe kolumny) | `Models\Order` | metoda (kopia nazwy i przewoźnika), punkt odbioru, pobranie, dopłata, waga |

Cena dostawy (`Shipping\ShippingQuotes`):
- Cena to najniższy próg wagowy kraju dostawy, który mieści paczkę. Waga to suma wag wariantów; wariant bez wagi liczy
  się jako 0.
- Metoda bez takiego progu w kraju nie jest dostępna.
- Dostawa jest darmowa od progu wartości produktów metody albo z kodu rabatowego „darmowa dostawa”.
- Pobranie dodaje dopłatę metody. Zamówienie za pobraniem nie ma płatności Tpay ani terminu płatności.
- Organizacja bez metod przyjmuje zamówienia bez dostawy (jak w etapie 6).

W zamówieniu:
- Klient wybiera metodę z ceną dla kraju dostawy, pobranie i paczkomat. Metoda z punktem odbioru pokazuje mapę InPost
  Geowidget v5 (`<inpost-geowidget>`, skrypt `resources/js/checkout.js`, publiczny token `INPOST_GEOWIDGET_TOKEN`).
  Bez JavaScriptu klient wpisuje kod paczkomatu.
- `Orders\PlaceOrder` sprawdza metodę jeszcze raz: kraj, wagę, pobranie i punkt. Jeśli coś się nie zgadza, rzuca
  `Orders\ShippingUnavailable`, a klient dostaje błąd przy sposobie dostawy.

Nadawanie (`Shipping\Shipments`, karta zamówienia w `/admiro` z `orders.manage`):
- Przycisk „Nadaj u przewoźnika” działa dla zamówienia opłaconego albo za pobraniem i nieanulowanego. Formularz
  podpowiada wagę zamówienia i paczkę metody.
- Przycisk „Odśwież” pobiera stan i numer przesyłki.
- „Etykieta PDF” zapisuje etykietę na dysku `SHOP_LABELS_DISK` (domyślnie `local`) przy pierwszym pobraniu.
- Gdy numer przesyłki jest znany, kupujący dostaje raz `Mail\ShipmentSentMail`.

| Przewoźnik | Klient | Uwagi |
| --- | --- | --- |
| InPost paczkomat / kurier | `Shipping\Carriers\InpostClient` | ShipX `POST /v1/organizations/{id}/shipments`. Zakup przesyłki idzie w tle, więc numer i etykieta są dostępne dopiero po „Odśwież”. Etykieta: `POST …/shipments/labels`, PDF A6. Przy pobraniu dochodzi ubezpieczenie. |
| Polkurier | `Shipping\Carriers\PolkurierClient` | `create_order`: kod przewoźnika w usłudze metody, punkt w `recipient.point_id`, pobranie na `COD_BANK_ACCOUNT`. Odbiór (`nocourierorder`) zamawia się w panelu Polkurier. Etykieta: `get_label`. |
| Apaczka | `Shipping\Carriers\ApaczkaClient` | `order_send/` z podpisem HMAC: numer usługi w usłudze metody, nadanie `SELF`. Etykieta: `waybill/{id}/`. |

Klucze przewoźników są w tym samym pliku co klucze Tpay (`.env.payments`): `INPOST_API_TOKEN`,
`INPOST_ORGANIZATION_ID`, `INPOST_GEOWIDGET_TOKEN`, `INPOST_SANDBOX`, `POLKURIER_LOGIN`, `POLKURIER_TOKEN`,
`POLKURIER_SANDBOX`, `APACZKA_APP_ID`, `APACZKA_APP_SECRET`, `COD_BANK_ACCOUNT`. Nadawca to zmienne `SHOP_SENDER_*`
w `.env`: `NAME`, `PERSON`, `STREET`, `BUILDING`, `POSTAL_CODE`, `CITY`, `COUNTRY`, `PHONE`, `EMAIL`.

Do potwierdzenia na sandboksach przewoźników (pola z dokumentacji i SDK, bez próbnych przesyłek):
- InPost: adres skryptu Geowidget na sandboksie i nazwa pola zdarzenia `onpointselect` (`detail` albo `details`).
- Polkurier: nazwa pola PDF w `get_label` i kody stanów `get_status`.
- Apaczka: kształt pól pobrania (`cod`) i punktu (`foreign_address_id`) w `order_send/`.

## Faktury (etap 9)

Faktury wystawia polygon (`Invoicing\IssueInvoice` → kolejka → Fakturownia nadaje numer) na koncie Fakturowni
organizacji sklepu (ustawienia fakturowania polygonu). Bez konta sklep nie wystawia faktur.
`Invoicing\OrderInvoices` łączy faktury z zamówieniami:

- **Kiedy:**
  - klient zaznacza w zamówieniu „Chcę fakturę” (`shop_orders.invoice_requested`), a faktura powstaje po opłaceniu
    (`Payments\OrderPayments`); przy pobraniu — po oznaczeniu zamówienia jako zrealizowane;
  - dowolne nieanulowane zamówienie bez faktury dostaje ją przyciskiem „Wystaw fakturę” na karcie zamówienia
    (`orders.manage`).
- **Nabywca:** dane do faktury zamówienia jako kontrahent polygonu w organizacji sklepu. Firma jest jedna dla
  jednego NIP-u. Osoba prywatna jest jedna dla pary e-mail + nazwa. Numer VAT spoza Polski trafia do uwag kontrahenta.
- **Pozycje** (`Invoicing\InvoiceLines`): ceny brutto z kopii zamówienia.
  - Rabat jest rozłożony proporcjonalnie, metodą największych reszt.
  - Pozycja niepodzielna na ilość rozpada się na dwie (n−1 sztuk i jedna z resztą).
  - Dostawa z dopłatą za pobranie jest osobną pozycją ze stawką największej pozycji.
  - Suma brutto faktury jest zawsze równa zapłaconej kwocie.
- **Korekta:** anulowanie zamówienia z fakturą (w panelu albo z braku płatności) wystawia fakturę korygującą do zera
  (`IssueInvoice::correct()`).
- **Klient:** `shop:invoices:deliver` co 5 minut wysyła fakturę i korektę e-mailem z PDF-em z Fakturowni
  (`Mail\OrderInvoiceMail`), gdy Fakturownia je przyjmie, każdą raz. PDF jest też w zamówieniu w koncie
  (`shop.orders.invoice`) i na podpisanym podziękowaniu gościa (`shop.storefront.invoice`).
- **Błąd wystawienia** (np. zły NIP nabywcy) trafia do `invoice_error` zamówienia i na kartę zamówienia.

Do sprawdzenia na koncie testowym Fakturowni:
- czy faktury od brutto (`calculating_strategy`) dają te same sumy;
- czy korekta (`correction_before_attributes` / `correction_after_attributes`) zostaje przyjęta.

## Zwroty (etap 10a)

| Tabela | Model | Rola |
| --- | --- | --- |
| `shop_returns` | `Models\OrderReturn` | zwrot: numer `<zamówienie>/Z<n>`, stan (`Enums\ReturnStatus`), powód, uwagi, konto przy pobraniu, kwota (z dostawą), notatka sklepu, korekta faktury |
| `shop_return_items` | `Models\OrderReturnItem` | pozycja zamówienia, sztuki, kwota zwrotu |
| `shop_payments.refunded_amount` | `Models\Payment` | kwota zwrócona z płatności (zwroty częściowe) |

Zgłoszenie (`Returns\OrderReturns::create()`):
- Działa dla zamówienia opłaconego albo za pobraniem, nieanulowanego, w terminie `shop.returns.days` (30) dni od
  złożenia.
- Klient może zwrócić najwyżej sztuki, których nie objął inny nieodrzucony zwrot.
- Klient z kontem zgłasza zwrot z zamówienia w koncie. Gość dostaje w mailu o nadaniu przesyłki podpisany adres,
  ważny do końca terminu.
- Przy pobraniu klient podaje konto.

Kwoty (`Returns\ReturnAmounts`):
- Kwota zwrotu to to, co klient zapłacił za te sztuki: ceny pozycji faktury od brutto (`Invoicing\InvoiceLines::rows()`)
  z rozłożonym rabatem.
- Sztuki zdejmuje się od końca pozycji zamówienia, z pominięciem sztuk zwróconych wcześniej.
- Dostawa wraca przy zwrocie, który domyka całe zamówienie.
- Wszystkie zwroty razem dają dokładnie kwotę zamówienia.

Panel („Zwroty”: podgląd z `orders.view`, kroki z `orders.manage`):
1. Przyjęcie albo odrzucenie z notatką.
2. „Towar dotarł”: ruch „zwrot od klienta” do magazynu domyślnego.
3. „Zwróć …”: część płatności w Tpay (`Payments\OrderPayments::refundAmount()`). Przy pobraniu osoba wysyła przelew
   sama i tylko potwierdza zwrot.
4. Zamówienie z fakturą dostaje korektę częściową (`IssueInvoice::correctPartially()` polygonu) na zwrócone pozycje.

Każda zmiana idzie do klienta e-mailem (`Mail\ReturnUpdatedMail`).

## Sygnalista (etap 10b)

Kanał zgłoszeń sygnalistów jest w polygonie, wspólny dla organizacji (polygon docs/baza-danych.md §25). Sklep
pokazuje w stopce witryny odnośnik „Zgłoś naruszenie” do formularza organizacji sklepu
(`polygon.whistleblowing.create`, `View\Composers\StorefrontFooterComposer`). Rejestr zgłoszeń jest w panelu
polygonu (`/polygon`) dla kont z rolą `whistleblowing` w tej organizacji.

## Newsletter (etap 10c)

| Tabela | Model | Rola |
| --- | --- | --- |
| `shop_newsletter_subscribers` | `Models\NewsletterSubscriber` | e-mail (unikalny w organizacji), język, stan (`Enums\SubscriberStatus`), źródło (stopka, zamówienie), konto klienta, czasy |
| `shop_newsletter_consents` | `Models\NewsletterConsent` | dziennik zgód: działanie, treść zgody przy zapisie, IP, czas |
| `shop_newsletter_campaigns` | `Models\NewsletterCampaign` | kampania: temat (`name`), Markdown, język odbiorców, stan, odbiorcy i wysłane |
| `shop_newsletter_deliveries` | `Models\NewsletterDelivery` | doręczenie (kampania + subskrybent, unikalne) |

Zapis (`Newsletter\Subscriptions`):
- Formularz w stopce (zgoda wymagana, pułapka `website`) albo pole w zamówieniu.
- Zawsze double opt-in: e-mail z podpisanym odnośnikiem ważnym 7 dni. Komunikat jest ten sam dla każdego adresu, a już
  potwierdzony adres nie dostaje drugiego maila.
- Wypis: stały podpisany odnośnik w stopce maila prowadzi do strony z przyciskiem, więc skaner poczty nikogo nie
  wypisze. Nagłówki `List-Unsubscribe` / `List-Unsubscribe-Post` (RFC 8058) wskazują podpisany POST poza sesją i CSRF.
- Każde działanie trafia do dziennika zgód.

Kampanie (`Newsletter\Campaigns`, panel „Kampanie” i „Subskrybenci” z `promotions.manage`):
- Szkic ma temat i Markdown (bezpieczny HTML z `RichText` polygonu). Można go wysłać testowo na wskazany adres.
- Start liczy potwierdzonych subskrybentów w języku kampanii (puste — wszyscy).
- `Jobs\SendNewsletterBatch` wysyła partie po 100 co 30 sekund. Doręczenia są zapisywane, więc ponowiona partia nie
  dubluje maili.
- Eksport potwierdzonych do CSV.

## Feedy produktowe (etap 10d)

Feedy są publiczne, bez sesji, i trzymane w pamięci podręcznej przez `shop.feeds.ttl` (3600 s). Zmiany katalogu widać
w nich najpóźniej po tym czasie.

| Feed | Adres | Format |
| --- | --- | --- |
| Google Merchant Center | `/feeds/google-{język}.xml` (`shop.storefront.feeds.google`) | RSS 2.0 z `g:` (`Feeds\GoogleFeed`) |
| Katalog Meta (Facebook, Instagram) | `/feeds/meta-{język}.xml` | ten sam format — Meta przyjmuje feed Google |
| Ceneo | `/feeds/ceneo.xml` (język domyślny) | `offers` v1 (`Feeds\CeneoFeed`) |

Oferty (`Feeds\FeedItems`):
- Oferta to każdy włączony wariant produktu widocznego na witrynie. Warianty jednego produktu łączy `item_group_id`
  (token produktu).
- Tytuł dostaje nazwę wariantu. Opis to krótki opis albo opis z Markdown bez znaczników.
- Odnośnik prowadzi do produktu z parametrem wariantu. Zdjęcia to najpierw zdjęcia wariantu, w szerokości 800 px.
- Cena: `price` to cena przed obniżką (gdy jest), a `sale_price` — bieżąca. Do tego GTIN (EAN, bez niego MPN = SKU),
  marka (`SHOP_FEED_BRAND`, inaczej nazwa organizacji), ścieżka kategorii głównej i waga.
- Dostępność liczy `Queries\StockAvailability`: w magazynie, na zamówienie albo niedostępny.
- Ceneo pomija oferty niedostępne. `avail` to 1 dla towaru dostępnego i 99 dla sprzedaży na zamówienie.

## Testy integracji

Lista kontrolna testów Tpay, Fakturowni, InPost, Polkurier, Apaczki, zwrotów, newslettera, sygnalisty i feedów na
kontach testowych: [testy-integracji.md](testy-integracji.md). Pierwszy krok to `php artisan shop:integrations:check`.
Komenda sprawdza połączenie z każdą integracją, która ma klucze, tylko odczytem i bez pokazywania kluczy. Wypisuje kody
przewoźników Polkurier i usługi Apaczki do metod dostawy.

