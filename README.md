# simplysmart/shop

Sklep internetowy na rdzeniu `simplysmart/polygon`: witryna i panel klienta (strefa `shop`) oraz panel sklepu `/admiro`
(strefa `shop_admin`). Wygląd: strefa `shop` — WebeShop Design System 2.0 „Emerald & Ink” na Tailwindzie; panel
`/admiro` — Material Design 3 panelu polygonu (tokeny i komponenty M3 polygonu, bez Tailwinda).

Paczka Composer: `simplysmart/shop`, namespace `Simplysmart\Shop\`. Stan: **etap 2** w toku (2a: schemat katalogu,
ceny z Omnibusem, zdjęcia WebP). Plan etapów: [docs/README.md](docs/README.md).

## Instalacja w projekcie

Projekt ma repozytorium `path` `../packages/*/*` (symlink), więc wystarczy:

```bash
composer require simplysmart/shop:@dev
php artisan migrate          # tabele stref shop i shop_admin
php artisan polygon:install  # role i uprawnienia panelu z src/database/install/shop.json
npm run build                # temat Tailwind strefy shop (src/public/build/, commitowany)
php artisan polygon:assets   # public/vendor/shop
php artisan storage:link     # lokalnie raz: zdjęcia produktów na dysku public (na serwerze robi to deploy)
php artisan shop_admin:account:create jan@example.com "Jan Kowalski" --role=owner
```

## Ustawienia (`.env`)

| Klucz | Domyślnie | Znaczenie |
| --- | --- | --- |
| `SHOP_STOREFRONT` | `false` | witryna sklepu na `/` (tylko na środowisku sklepu) |
| `SHOP_SLUG` | `sklep` | segment URL strefy klientów; pusty (`SHOP_SLUG=`) — bez segmentu (`/signin`) |
| `SHOP_ADMIN_SLUG` | `admiro` | segment URL panelu sklepu |
| `SHOP_LOCALES` | `pl,en` | języki treści katalogu, pierwszy domyślny |
| `SHOP_IMAGES_DISK` | `public` | dysk zdjęć produktów (z publicznymi adresami) |

## Strefy

| Strefa | Slug | Konta | Trasy |
| --- | --- | --- | --- |
| `shop` | `SHOP_SLUG` | `shop_accounts` (`Models\ShopAccount`) | `src/routes/shop/` |
| `shop_admin` | `admiro` | `shop_admin_accounts` (`Models\ShopAdminAccount`), `url_key` | `src/routes/admin/` |

Logowanie obu stref: kod z e-maila + PIN (polygon). Role panelu: `owner`, `manager`, `sales`, `warehouse`, `content`,
`support` (`src/database/install/shop.json`, uprawnienia `Enums\ShopAdminPermission`).

## Jakość kodu

```bash
composer install   # raz, w katalogu paczki
composer check     # Pint (PER + nagłówek licencji), PHPStan max
# testy z projektu:
php artisan test --compact vendor/simplysmart/shop/tests/Integration
```

## Licencja

Simplysmart Restricted Source License 1.0 — © 2026 Marcin Ulezalka.

- [Polski (wiążąca)](LICENSE.md)
- [English (translation)](LICENSE.en.md)

Użytek komercyjny wymaga wpisu w pliku atrybucji projektu — wzór w [THIRD_PARTY.md](THIRD_PARTY.md).
