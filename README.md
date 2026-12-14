# Zrno

Spletna trgovina s kavo za seminarsko nalogo pri predmetu Elektronsko poslovanje. Spletna in Android aplikacija bosta uporabljali isti katalog, košarico in naročila prek PHP strežnika in baze MySQL.

`main` vsebuje začetno ogrodje z uvodno stranjo in shemo baze. Načrt funkcionalnosti in razdelitev dela sta v [NACRT.md](NACRT.md).

| Mapa | Vsebina |
| --- | --- |
| `web/` | PHP MVC, pogled trgovine in vstopna točka v `public/` |
| `database/` | Shema MySQL in vzorčni izdelki |
| `android/` | Predvideno mesto za Android Studio projekt |
| `infra/apache/` | Primera nastavitev Apache za HTTP in HTTPS |
| `docs/` | Osnutek API-ja za spletno in mobilno aplikacijo |
| `report/` | Predloga poročila LaTeX |

## Lokalni zagon

1. Namestita PHP 8.2 ali novejši. V korenu repozitorija zaženita:

   ```sh
   php -S localhost:8000 -t web/public
   ```

2. Odprita `http://localhost:8000/`. Uvodna stran deluje samostojno. Za razvoj kataloga namestita še MySQL 8 in omogočita razširitev PHP `pdo_mysql`.
3. S svojim skrbniškim uporabnikom MySQL uvozita shemo in nato vzorčne podatke:

   ```sh
   mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS zrno CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   mysql -u root -p zrno -e "source database/schema.sql"
   mysql -u root -p zrno -e "source database/seed.sql"
   ```

4. Za povezavo iz PHP nastavita okoljski spremenljivki `ZRNO_DB_USER` in `ZRNO_DB_PASSWORD`. Privzeti naslov je `127.0.0.1:3306`, privzeta baza `zrno`. Po potrebi nastavitve spremenita z `ZRNO_DB_HOST`, `ZRNO_DB_PORT` in `ZRNO_DB_NAME`. Geslo hranita v lokalnem okolju.

Za Apache uporabita kot `DocumentRoot` samo `web/public`. Pot do projekta, ime gostitelja in poti do potrdil nastavita po primeru v `infra/apache/`.

## Delo v paru

Vsako funkcionalnost razvijajta na svoji veji `feature/...` in jo združita prek pull requesta. Pred delom, ki hkrati vpliva na Android in PHP, uskladita podatkovni model in predlog API-ja v [docs/API.md](docs/API.md).
