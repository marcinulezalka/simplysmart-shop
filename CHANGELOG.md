# Changelog

Format: [Keep a Changelog](https://keepachangelog.com/pl/1.1.0/), wersje: [SemVer](https://semver.org/lang/pl/).

## [Unreleased]

### Changed

- Konto strefy w `AdminContext` i `CurrentCustomer` przez `CurrentAccount::requireOf()` polygonu zamiast własnego
  sprawdzenia klasy (bez zmiany zachowania — 403 jak dotąd).

## [0.3.0] - 2026-12-10

### Added

- `php artisan shop:integrations:check`: sprawdzenie połączenia z Tpay, InPost, Polkurier, Apaczką i Fakturownią
  (tylko odczyt, bez kluczy w wyniku) i lista kontrolna testów na sandboksach (docs/testy-integracji.md).

### Fixed

- Równoległe żądania nie psują już stanu:
  - dwa zgłoszenia zwrotu naraz nie przekroczą zamówionych sztuk;
  - podwójne „Towar dotarł” albo „Zwróć” nie oddaje towaru ani pieniędzy dwa razy;
  - podwójne „Wystaw fakturę” nie tworzy drugiej faktury.
  - podwójne „Nadaj u przewoźnika” nie nadaje drugiej paczki; kolejną paczkę do zamówienia z przesyłką trzeba
    potwierdzić polem „Kolejna paczka”.
- Dwa pierwsze zamówienia nowego roku złożone jednocześnie nie kończą się błędem numeracji.

### Security

- Formularz newslettera nie wysyła już kolejnych maili potwierdzenia na ten sam czekający adres częściej niż co
  15 minut, więc nie da się nim zasypać cudzej skrzynki.
- Eksport subskrybentów do CSV nie przenosi formuł (komórki zaczynające się od `=`, `+`, `-`, `@` dostają apostrof).

## [0.2.0] - 2026-12-10

### Added

- Feedy produktowe (etap 10d): Google Merchant i katalog Meta w każdym języku sklepu oraz Ceneo — oferta na wariant
  z ceną i ceną promocyjną, dostępnością, EAN, zdjęciami i kategorią; `SHOP_FEED_BRAND` ustawia markę.
- Newsletter (etap 10c):
  - Zapis w stopce i w zamówieniu z potwierdzeniem e-mailem (double opt-in) i dziennikiem zgód.
  - Wypis odnośnikiem z maila albo jednym kliknięciem w kliencie poczty.
  - Panel „Kampanie”: szkic w Markdown, wysyłka testowa i wysyłka do potwierdzonych partiami.
  - Panel „Subskrybenci”: liczby, wyszukiwanie i eksport CSV.
- Stopka witryny prowadzi do kanału zgłoszeń sygnalistów polygonu („Zgłoś naruszenie”, etap 10b).
- Zwroty (etap 10a):
  - Klient zgłasza zwrot z zamówienia w koncie (gość — z linku w mailu o nadaniu): wybiera sztuki, powód, a przy
    pobraniu podaje konto. Termin: 30 dni od złożenia.
  - Kwota zwrotu to to, co klient zapłacił za te sztuki (z rabatem); dostawa wraca przy zwrocie całości.
  - Panel „Zwroty”: przyjęcie albo odrzucenie, towar dotarł (stan wraca do magazynu), zwrot pieniędzy w Tpay
    (częściowy) albo przelewem przy pobraniu i korekta częściowa faktury. Klient dostaje e-mail przy każdej zmianie.
- Faktury (etap 9):
  - W zamówieniu „Chcę fakturę”: faktura na dane do faktury powstaje po opłaceniu (pobranie — po realizacji),
    a na karcie zamówienia jest przycisk „Wystaw fakturę”.
  - Faktury liczone od brutto, z rabatem i dostawą, zawsze na zapłaconą kwotę.
  - Anulowanie zamówienia z fakturą wystawia fakturę korygującą.
  - Klient dostaje fakturę i korektę e-mailem z PDF-em i pobiera je z zamówienia w koncie albo z podziękowania.
- Dostawy (etap 8):
  - Metody dostawy w panelu (`/admiro`, „Metody dostawy”, `sales.configure`): ceny per kraj z progami wagowymi,
    darmowa dostawa od kwoty, pobranie z dopłatą, przewoźnik (InPost paczkomat i kurier, Polkurier, Apaczka) i domyślna
    paczka.
  - W zamówieniu wybór sposobu dostawy z ceną, płatność przy odbiorze (bez Tpay) i paczkomat na mapie InPost albo
    kodem.
  - Na karcie zamówienia nadanie przesyłki u przewoźnika, odświeżenie numeru i etykieta PDF; klient dostaje e-mail
    z numerem przesyłki i widzi go w zamówieniu.
  - Klucze przewoźników w pliku kluczy `.env.payments`, dane nadawcy w `SHOP_SENDER_*`.
- Płatności Tpay (etap 7):
  - Po złożeniu zamówienia klient przechodzi na stronę płatności Tpay. Przycisk „Zapłać” jest też na podziękowaniu,
    w panelu klienta i w mailu.
  - Powiadomienia Tpay są sprawdzane podpisem JWS i sumą kontrolną; opłacone zamówienie ma czas opłacenia w panelu.
  - Nieopłacone zamówienie jest anulowane po 24 godzinach (`shop:orders:cancel-unpaid`): towar wraca do magazynów,
    a klient dostaje e-mail.
  - Anulowanie opłaconego zamówienia zleca pełny zwrot w Tpay.
  - Klucze Tpay w osobnym pliku `.env.payments` (`TPAY_CLIENT_ID`, `TPAY_CLIENT_SECRET`, `TPAY_SECURITY_CODE`,
    `TPAY_SANDBOX`); bez nich zamówienia są jak dotąd bez płatności online.
- Koszyk, zamówienia i kody rabatowe (etap 6):
  - Koszyk `/koszyk` rezerwuje towar od dodania. Rezerwacja trwa 30 minut i odnawia się przy każdej wizycie i zmianie.
    Ilości, których już nie ma, koszyk poprawia; produkty wycofane z witryny usuwa.
  - Zamówienie `/zamowienie` jako gość (e-mail) albo z konta (e-mail konta i adresy domyślne), z danymi do faktury
    i zgodą na regulamin. Stan schodzi z magazynu przy złożeniu. Zamówienie dostaje numer `RRRR/NNNNNN`, a klient
    e-mail z potwierdzeniem.
  - Zamówienia w panelu klienta (`/sklep/konto/zamowienia`) i na pulpicie.
  - Kody rabatowe: procent albo kwota z progiem wartości produktów i okresem ważności, oraz darmowa dostawa (działa
    od etapu 8). Bez limitu użyć.
  - Bufor bezpieczeństwa stanu: tylu sztuk witryna nie sprzeda. Domyślny ustawia `SHOP_SAFETY_STOCK`, a wariant może
    mieć własny; widać go na ekranie „Stany”.
  - Panel `/admiro`, grupa „Sprzedaż”: „Zamówienia” (stan, karta, anulowanie oddające towar do magazynów) i „Kody
    rabatowe”.
  - `shop:carts:prune` codziennie usuwa porzucone koszyki.
- Konta klientów (etap 5):
  - Rejestracja `/sklep/rejestracja`: imię i nazwisko, e-mail i akceptacja regulaminu z polityką prywatności, potem kod
    z e-maila i ustawienie PIN-u. Zajęty adres dostaje ten sam następny krok, bez zmiany konta.
  - Panel klienta: pulpit z adresami domyślnymi, profil (imię i nazwisko, telefon) i książka adresów z adresem
    domyślnym do dostawy i do faktury; adres firmowy z NIP-em sprawdzanym sumą kontrolną.
  - Ekran bezpieczeństwa konta i maile logowania w wyglądzie sklepu.
  - `SHOP_TERMS_PAGE` — slug strony witryny z regulaminem w zgodzie rejestracji (domyślnie `regulamin`).
- Witryna z sekcji (etap 4):
  - Strony witryny w organizacji: strona główna na `/` (bez niej — strona zastępcza) i pozostałe pod `/strona/{slug}`,
    z tytułem, wstępem, slugiem i SEO w językach sklepu.
  - Sekcje strony: baner główny, kafle kategorii, siatka produktów z kategorii albo całego katalogu, promocja, pasek
    wyróżników z ikonami i tekst w Markdown. Teksty w językach sklepu z językiem domyślnym w zapasie; ukryte i puste
    sekcje znikają.
  - Stopka z kolumnami odnośników do stron witryny albo adresów (`/ścieżka`, `https://…`).
  - Panel `/admiro`, grupa „Witryna” (`website.manage`): „Strony” z edytorem sekcji (dodanie, zmiana, przesuwanie,
    usuwanie) i „Stopka”.
- Magazyn w panelu `/admiro` (etap 3b):
  - „Stany”: stan wariantów w magazynach, rezerwacje i dostępność, dziennik ruchów. Ruchy i przesunięcia zapisują
    role z `inventory.manage`.
  - „Magazyny”: magazyn sprzedażowy i domyślny.
  - W formularzu wariantu flaga sprzedaży bez stanu.
- Witryna pokazuje dostępność: produkt „Niedostępny”, wariant „Dostępny” albo „Na zamówienie”. Strona produktu startuje
  od najtańszego wariantu, który można kupić.
- Magazyn (etap 3a):
  - Kilka magazynów w organizacji, z magazynem domyślnym tworzonym przy pierwszym użyciu.
  - Ruchy: przyjęcie, wydanie, korekta, przesunięcie i sprzedaż. Każdy ruch trafia do dziennika ze stanem po ruchu, a stan
    nie spada poniżej zera.
  - Dostępność wariantu: suma magazynów sprzedażowych minus żywe rezerwacje.
  - Rezerwacje stanu dla posiadacza wygasają po 30 minutach; wygasłe usuwa `shop:reservations:prune` co 5 minut.
  - Wariant może mieć flagę sprzedaży bez stanu.
- Witryna katalogu (etap 2c) dla organizacji z `SHOP_ORGANIZATION`: strony kategorii z podkategoriami, filtrami cech
  i sortowaniem, wyszukiwarka po nazwie i SKU, strona produktu z wyborem wariantu, galerią, ceną przed obniżką
  i najniższą ceną z 30 dni (Omnibus), opisem i cechami, a w nagłówku wyszukiwarka i menu kategorii z mega menu —
  bez JavaScriptu.
- Produkty w panelu `/admiro` (etap 2b-2): lista z wyszukiwaniem po nazwie i SKU, dodanie produktu z pierwszym wariantem,
  kartoteka (stawka VAT, kategoria główna i dodatkowe, cechy, stan, treść z opisem w Markdown w językach sklepu),
  warianty z cechami rozróżniającymi, ceną brutto, ceną przed obniżką i najniższą ceną z 30 dni (Omnibus) oraz galeria
  zdjęć z wariantem i tekstem alternatywnym.
- Panel katalogu w `/admiro` (etap 2b-1): kategorie (drzewo, treść, slug i SEO w językach sklepu) i cechy z wartościami
  (kod z nazwy, kolor próbnika, filtr, oś wariantów) w bieżącej organizacji konta z przełącznikiem organizacji; podgląd
  dla `catalog.view`, zmiany dla `catalog.manage`; ochrona przed cyklem kategorii, usunięciem gałęzi i wartości w użyciu.
- Schemat katalogu (etap 2a) per organizacja: drzewo kategorii, cechy z wartościami (filtry, osie wariantów), produkty
  z treścią i SEO w językach sklepu (`SHOP_LOCALES`), warianty z SKU, EAN, ceną brutto, ceną przed obniżką i wagą,
  zdjęcia; wszystkie tabele z historią.
- Ceny z dyrektywą Omnibus: zmiana ceny wariantu zapisuje okres ceny, a przy obniżce dostępna jest najniższa cena
  z 30 dni przed nią.
- Zdjęcia produktów przez `intervention/image` (GD): walidacja typu, rozmiaru i wymiarów przed dekodowaniem, zapis jako
  WebP w trzech szerokościach bez EXIF, na dysku `SHOP_IMAGES_DISK` (link `public/storage` tworzy deploy polygonu).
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

- Witryna na `/` działa w sesji strefy `shop` zamiast grupy `web`, więc rozpoznaje zalogowanego klienta.
- Strefa `shop`: każde logowanie wymaga kodu z e-maila i PIN-u (zaufane urządzenia wyłączone), a pulpit konta jest pod
  `/sklep/konto`.
- Pasek boczny panelu grupuje sekcje przez `ZoneNavigation::grouped()` polygonu zamiast własnej pętli.
