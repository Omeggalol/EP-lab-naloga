# Zrno

Spletna trgovina s kavo za seminarsko nalogo pri predmetu Elektronsko poslovanje. Spletna in Android aplikacija bosta uporabljali isti katalog, košarico in naročila prek PHP strežnika in baze MySQL.

Trgovina prikazuje aktivne kave iz MySQL. Glej [načrt dela](NACRT.md), [podatkovni model](docs/01-podatkovni-model.md) in [razlago kataloga s primeri za preizkus](docs/02-katalog.md).

| Mapa | Vsebina |
| --- | --- |
| `web/` | PHP MVC, pogled trgovine in vstopna točka v `public/` |
| `database/` | Shema MySQL in vzorčni izdelki |
| `android/` | Predvideno mesto za Android Studio projekt |
| `infra/apache/` | Primera nastavitev Apache za HTTP in HTTPS |
| `docs/` | Razlaga baze in kataloga ter osnutek API-ja |
| `report/` | Predloga poročila LaTeX |

## Lokalni zagon

Potrebujeta PHP 8.2 ali novejši z razširitvijo `pdo_mysql` in MySQL 8. Vse ukaze zaženita v korenu repozitorija. Če že imata delujočo povezavo v `web/config/local.php`, preskočita na drugi korak.

1. Če sta bazo `zrno` že ustvarila v Workbenchu, za lokalni Apache na Ubuntuju uporabita naslednji ukaz.

   ```sh
   bash database/setup.sh --existing --apache
   ```

   Skripta vpraša za geslo skrbnika MySQL (privzeto `root`), ustvari račun `zrno_app` in shrani njegovo naključno geslo v lokalno datoteko `web/config/local.php`, ki jo Git prezre. Če ta datoteka ali račun že obstaja, ju skripta ne prepiše. Možnost `--apache` uporabi `setfacl` za dostop uporabnika `www-data`. Za vgrajeni strežnik PHP jo lahko izpustita.

   Pri `--existing` se shema in podatki ne uvozijo. Samo za povsem novo bazo uporabita `bash database/setup.sh --apache`, ki ustvari shemo in uvozi kave ter poti do slik.

2. Preverita povezavo s `php database/check.php`. Če vzorčnih kav še ni, v Workbenchu izberita privzeto shemo `zrno` in izvedita [seed.sql](database/seed.sql). Nato zaženita `php database/seed-images.php`. Če so slike že povezane, bo skripta dodala 0 vrstic.

3. Odprita naslov trgovine v Apacheju ali zaženita `php -S localhost:8000 -t web/public` in odprita [localhost:8000](http://localhost:8000/).

Če uporabljata obstoječ račun MySQL, lahko namesto skripte nastavita `ZRNO_DB_USER` in `ZRNO_DB_PASSWORD`. Privzeti naslov za povezavo prek okolja je `127.0.0.1:3306`, privzeta baza `zrno`. Naslov in ime baze lahko spremenita z `ZRNO_DB_HOST`, `ZRNO_DB_PORT` in `ZRNO_DB_NAME`.

Za Apache uporabita kot `DocumentRoot` samo `web/public`. Pot do projekta, ime gostitelja in poti do potrdil nastavita po primeru v `infra/apache/`.

## Delo v paru

Vsako funkcionalnost razvijajta na svoji veji `feature/...` in jo združita prek pull requesta. Pred delom, ki hkrati vpliva na Android in PHP, uskladita podatkovni model in predlog API-ja v [docs/API.md](docs/API.md).
