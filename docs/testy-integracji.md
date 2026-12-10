# Testy integracji na sandboksach

Lista kontrolna przed uruchomieniem sklepu: każda integracja na koncie testowym operatora, z oczekiwanym wynikiem.
Pola API części integracji pochodzą z dokumentacji i SDK, a nie z prawdziwych odpowiedzi (patrz README → „Do
potwierdzenia”). Te testy je potwierdzają albo pokazują, co poprawić.

## 0. Przygotowanie

Środowisko testowe (pre-produkcja albo lokalnie z publicznym adresem — Tpay musi dosięgnąć powiadomień):

- `.env`: `SHOP_STOREFRONT=true`, `SHOP_ORGANIZATION=<token organizacji sklepu>`, `SHOP_SLUG=` (pusty na środowisku
  sklepu), `QUEUE_CONNECTION=database` (albo `sync` lokalnie), `APP_URL` z publicznym adresem HTTPS.
- `.env` — nadawca przesyłek: `SHOP_SENDER_NAME`, `SHOP_SENDER_PERSON`, `SHOP_SENDER_STREET`, `SHOP_SENDER_BUILDING`,
  `SHOP_SENDER_POSTAL_CODE`, `SHOP_SENDER_CITY`, `SHOP_SENDER_PHONE`, `SHOP_SENDER_EMAIL`.
- `.env.payments` obok `.env` (nie trafia do repozytorium, na serwer kopiuje się go ręcznie):

  ```dotenv
  TPAY_CLIENT_ID=
  TPAY_CLIENT_SECRET=
  TPAY_SECURITY_CODE=
  TPAY_SANDBOX=true
  INPOST_API_TOKEN=
  INPOST_ORGANIZATION_ID=
  INPOST_GEOWIDGET_TOKEN=
  INPOST_SANDBOX=true
  POLKURIER_LOGIN=
  POLKURIER_TOKEN=
  POLKURIER_SANDBOX=true
  APACZKA_APP_ID=
  APACZKA_APP_SECRET=
  COD_BANK_ACCOUNT=
  ```

- `php artisan migrate`, `php artisan polygon:install` (role, także `whistleblowing`), `php artisan config:clear`.
- Fakturownia: konto testowe podpięte w ustawieniach fakturowania polygonu dla organizacji sklepu.
- W `/admiro`: magazyn ze stanem, produkt opublikowany z wagą wariantu, metody dostawy (krok 3) z cenami dla Polski.

**Krok 0 — połączenie:** `php artisan shop:integrations:check`. Oczekiwane: każda integracja z kluczami ma „OK”.
Polkurier wypisuje kody przewoźników, a Apaczka — numery usług. Przepisz je do pola „Usługa przewoźnika” metod
dostawy. Komenda nie pokazuje kluczy.

## 1. Tpay (płatność, powiadomienie, zwroty)

| # | Działanie | Oczekiwane |
| --- | --- | --- |
| 1.1 | Zamówienie jako gość, metoda bez pobrania | przekierowanie na stronę płatności sandboksu Tpay |
| 1.2 | Opłać testowo (BLIK/przelew testowy) | powrót na podziękowanie; po chwili „Opłacone” (powiadomienie przyszło) |
| 1.3 | Panel → zamówienie → Płatności | płatność „Opłacona”, widać tytuł transakcji |
| 1.4 | Zwrot części (krok 6.4) | Tpay przyjmuje zwrot części kwoty |
| 1.5 | Anuluj opłacone zamówienie | płatność „Zwrócona”; zwrot widoczny w panelu Tpay |
| 1.6 | Zamówienie bez zapłaty, `php artisan shop:orders:cancel-unpaid` po terminie (albo z krótszym `shop.payments.cancel_after_hours`) | zamówienie anulowane, towar wrócił, mail o anulowaniu |

Do potwierdzenia: czy odpowiedź `POST /transactions` ma `transactionId` (panel → płatność, kolumna tytułu/identyfikatora),
czy zwrot przyjmuje ten identyfikator, czy powiadomienie przechodzi weryfikację podpisu JWS i sumy md5. W logu
aplikacji nie może być wpisu „Odrzucone powiadomienie o płatności”.

## 2. Fakturownia (faktury od brutto i korekty)

| # | Działanie | Oczekiwane |
| --- | --- | --- |
| 2.1 | Zamówienie z „Chcę fakturę” (firma z NIP-em), z kodem rabatowym i dostawą, opłacone | w Fakturowni faktura z ceną brutto; suma = zapłacona kwota co do grosza |
| 2.2 | Po kilku minutach (`shop:invoices:deliver`) | klient dostaje mail z PDF-em; PDF też w koncie klienta |
| 2.3 | Zwrot jednej sztuki (krok 6) | korekta częściowa w Fakturowni: pozycja przed i po, kwota zwrotu |
| 2.4 | Anulowanie zamówienia z fakturą | korekta do zera |

Do potwierdzenia: czy Fakturownia przyjmuje `calculating_strategy` z `keep_gross` (sumy jak w sklepie) i korekty
z `correction_before_attributes` / `correction_after_attributes`. Błąd wysyłki faktury widać w panelu polygonu
(Faktury), a w zamówieniu jako „Błąd faktury”.

## 3. Metody dostawy i mapa paczkomatów

| # | Działanie | Oczekiwane |
| --- | --- | --- |
| 3.1 | `/admiro` → Metody dostawy: InPost Paczkomat (punkt odbioru), InPost Kurier, Polkurier (kod z kroku 0), Apaczka (numer usługi z kroku 0) z cenami i progami wagi | metody zapisane |
| 3.2 | Zamówienie → metoda z punktem odbioru | mapa InPost się wczytuje (token Geowidget); wybór paczkomatu wpisuje kod |
| 3.3 | Pobranie przy metodzie, która na nie pozwala | do kosztu dostawy dochodzi dopłata; brak przekierowania do Tpay |

Do potwierdzenia: adres skryptu Geowidget na sandboksie i to, że wybór punktu wypełnia pole kodu (zdarzenie
`onpointselect`, pole `detail` albo `details`).

## 4. InPost ShipX

| # | Działanie | Oczekiwane |
| --- | --- | --- |
| 4.1 | Panel → opłacone zamówienie (paczkomat) → „Nadaj u przewoźnika” | przesyłka utworzona, numer „w drodze” |
| 4.2 | „Odśwież” po chwili | stan „Potwierdzona”, numer przesyłki; klient dostaje mail z numerem |
| 4.3 | „Etykieta PDF” | pobiera się etykieta A6 |
| 4.4 | To samo dla kuriera InPost i zamówienia za pobraniem | przesyłka z kwotą pobrania i ubezpieczeniem |

## 5. Polkurier i Apaczka

| # | Działanie | Oczekiwane |
| --- | --- | --- |
| 5.1 | Zamówienie z metodą Polkurier → „Nadaj u przewoźnika” | zamówienie w panelu Polkurier, numer przesyłki w sklepie |
| 5.2 | „Etykieta PDF” | etykieta się pobiera |
| 5.3 | To samo z Apaczką (także punkt odbioru i pobranie) | zamówienie w panelu Apaczki z numerem i etykietą |

Do potwierdzenia: Polkurier — nazwa pola PDF w `get_label` i kody stanów; Apaczka — kształt pól pobrania (`cod`)
i punktu (`foreign_address_id`) w `order_send/`. Odmowa przewoźnika pokazuje się przy formularzu nadania z jego
komunikatem — przepisz go do zgłoszenia poprawki.

## 6. Zwroty

| # | Działanie | Oczekiwane |
| --- | --- | --- |
| 6.1 | Klient: zamówienie w koncie → „Zwróć produkty” (jedna sztuka) | zwrot zgłoszony, mail do klienta |
| 6.2 | Panel → Zwroty → Przyjmij zwrot | mail „przyjęty” |
| 6.3 | Towar dotarł | ruch „Zwrot od klienta”, stan +1 |
| 6.4 | Zwróć kwotę | zwrot części w Tpay (krok 1.4), korekta częściowa faktury (krok 2.3) |

## 7. Newsletter, sygnalista, feedy

| # | Działanie | Oczekiwane |
| --- | --- | --- |
| 7.1 | Zapis w stopce | mail z potwierdzeniem; po kliknięciu stan „Potwierdzony” |
| 7.2 | Kampania testowa na własny adres, potem wysyłka | treść z Markdown; w kliencie poczty przycisk „Wypisz” działa |
| 7.3 | Stopka → „Zgłoś naruszenie” → zgłoszenie anonimowe | kod sprawy; zgłoszenie w panelu polygonu dla roli `whistleblowing` |
| 7.4 | `/feeds/google-pl.xml` w narzędziu diagnostyki Merchant Center, `/feeds/ceneo.xml` w panelu Ceneo | feed bez błędów |

## Zgłaszanie wyników

Przy każdym błędzie zapisz: numer kroku, komunikat z panelu albo logu (`storage/logs/laravel.log`, bez kluczy), numer
zamówienia. Poprawki pól API idą do klientów w `src/app/Payments/Tpay`, `src/app/Shipping/Carriers` i (faktury)
`Integrations/Fakturownia/InvoiceMapper.php` polygonu.
