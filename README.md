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
3. Če sta bazo `zrno` že ustvarila v Workbenchu, za lokalni Apache na Ubuntuju zaženita v korenu projekta:

   ```sh
   bash database/setup.sh --existing --apache
   ```

   Skripta vpraša za geslo skrbnika MySQL (privzeto `root`), ustvari račun `zrno_app` in shrani njegovo naključno geslo v lokalno datoteko `web/config/local.php`, ki jo Git prezre. Če ta datoteka ali račun že obstaja, ju skripta ne prepiše. Možnost `--apache` uporabi `setfacl` za dostop uporabnika `www-data`. Za vgrajeni strežnik PHP jo lahko izpustita.

   Pri `--existing` se shema in podatki ne uvozijo. Če je katalog prazen, v Workbenchu izberita privzeto shemo `zrno` in izvedita [seed.sql](database/seed.sql). Samo za povsem novo bazo uporabita `bash database/setup.sh --apache`, ki ustvari tudi shemo in uvozi podatke.

4. Povezavo lahko kadar koli preverita z `php database/check.php`. Če uporabljata obstoječ račun MySQL, lahko namesto skripte nastavita `ZRNO_DB_USER` in `ZRNO_DB_PASSWORD`. Privzeti naslov za povezavo prek okolja je `127.0.0.1:3306`, privzeta baza `zrno`. Naslov in ime baze lahko spremenita z `ZRNO_DB_HOST`, `ZRNO_DB_PORT` in `ZRNO_DB_NAME`.

Za Apache uporabita kot `DocumentRoot` samo `web/public`. Pot do projekta, ime gostitelja in poti do potrdil nastavita po primeru v `infra/apache/`.

## Delo v paru

Vsako funkcionalnost razvijajta na svoji veji `feature/...` in jo združita prek pull requesta. Pred delom, ki hkrati vpliva na Android in PHP, uskladita podatkovni model in predlog API-ja v [docs/API.md](docs/API.md).
