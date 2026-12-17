# Zrno

Spletna trgovina s kavo za seminarsko nalogo pri predmetu Elektronsko poslovanje. Spletna in Android aplikacija bosta uporabljali isti katalog, košarico in naročila prek PHP strežnika in baze MySQL.

> [!IMPORTANT]
> **Za zagovor** · [Kaj zahtevajo navodila glede varnosti in zakaj uporabljamo CSRF?](docs/POMEMBNO-varnost.md) V zapiskih sta tudi primer iz košarice in preizkus v brskalniku.

Trgovina prikazuje aktivne kave iz MySQL. Glej [načrt dela](NACRT.md), [podatkovni model](docs/01-podatkovni-model.md) in [razlago kataloga s primeri za preizkus](docs/02-katalog.md).

Za preizkus računa stranke sledita navodilom za [registracijo](docs/03-registracija.md), [prijavo in odjavo](docs/04-prijava.md), [urejanje profila](docs/05-profil.md) in [spremembo gesla](docs/06-geslo.md). Po prijavi lahko preizkusita še [košarico](docs/07-kosarica.md), [predračun in oddajo naročila](docs/08-zakljucek-nakupa.md) ter [zgodovino naročil](docs/09-moja-narocila.md).

Za Android je pripravljen [API za katalog, račun, nakup in zgodovino naročil](docs/API.md). Stranko za preizkus najprej registrirajta v spletni trgovini na istem strežniku. Nato preizkusita [prijavo s curl](docs/10-api-prijava.md), [urejanje profila](docs/11-api-profil.md), [skupno košarico in oddajo naročila](docs/12-api-nakup.md) ter [seznam in podrobnosti naročil](docs/13-api-narocila.md).

| Mapa | Vsebina |
| --- | --- |
| `web/` | PHP MVC, pogled trgovine in vstopna točka v `public/` |
| `database/` | Shema MySQL in vzorčni izdelki |
| `android/` | Predvideno mesto za Android Studio projekt |
| `infra/apache/` | Primera nastavitev Apache za HTTP in HTTPS |
| `docs/` | Razlaga baze, kataloga, računov strank, nakupa in API-ja |
| `report/` | Predloga poročila LaTeX |

## Lokalni zagon

Potrebujeta PHP 8.2 ali novejši z razširitvama `pdo_mysql` in `zlib` ter MySQL 8. Za [slikovno CAPTCHA pri registraciji](docs/14-captcha.md) ne potrebujeta zunanjega računa ali ključa. Vse ukaze zaženita v korenu repozitorija. Če že imata delujočo povezavo v `web/config/local.php`, preskočita na drugi korak.

1. Če sta bazo `zrno` že ustvarila v Workbenchu, za lokalni Apache na Ubuntuju uporabita naslednji ukaz.

   ```sh
   bash database/setup.sh --existing --apache
   ```

   Skripta vpraša za geslo skrbnika MySQL (privzeto `root`), ustvari račun `zrno_app` in shrani njegovo naključno geslo v lokalno datoteko `web/config/local.php`, ki jo Git prezre. Če ta datoteka ali račun že obstaja, ju skripta ne prepiše. Možnost `--apache` uporabi `setfacl` za dostop uporabnika `www-data`. Za vgrajeni strežnik PHP jo lahko izpustita.

   Pri `--existing` se shema in podatki ne uvozijo. Samo za povsem novo bazo uporabita `bash database/setup.sh --apache`, ki ustvari shemo in uvozi kave ter poti do slik.

2. Preverita povezavo s `php database/check.php`. Če vzorčnih kav še ni, v Workbenchu izberita privzeto shemo `zrno` in izvedita [seed.sql](database/seed.sql). Nato zaženita `php database/seed-images.php`. Če so slike že povezane, bo skripta dodala 0 vrstic.

3. Za delo z računom stranke odprita trgovino v Apacheju prek HTTPS. Pri lokalnem vzdevku za NetBeans je naslov [https://localhost/netbeans/EP-lab-naloga/web/public/](https://localhost/netbeans/EP-lab-naloga/web/public/). Za ogled javnega kataloga zadošča tudi `php -S localhost:8000 -t web/public` in obisk [localhost:8000](http://localhost:8000/).

Če uporabljata obstoječ račun MySQL, lahko namesto skripte nastavita `ZRNO_DB_USER` in `ZRNO_DB_PASSWORD`. Privzeti naslov za povezavo prek okolja je `127.0.0.1:3306`, privzeta baza `zrno`. Naslov in ime baze lahko spremenita z `ZRNO_DB_HOST`, `ZRNO_DB_PORT` in `ZRNO_DB_NAME`.

Za Apache uporabita kot `DocumentRoot` samo `web/public`. Pot do projekta, ime gostitelja in poti do potrdil nastavita po primeru v `infra/apache/`. Pri preusmeritvi obrazcev s HTTP na HTTPS je privzeti gostitelj `localhost`. Če uporabljata `zrno.local`, v Apachejev blok `<VirtualHost *:80>` dodajta `SetEnv ZRNO_HTTPS_HOST zrno.local`.

## Preizkus

Za celoten samodejni preizkus na Ubuntuju zaženita naslednji ukaz brez `sudo`.

```sh
bash tests/database.sh --all
```

Skripta preveri PHP in bazo, nato zažene ločen Apache ter pošlje zahteve trgovini in API-ju. Za spletni del potrebuje Apache z modulom PHP, OpenSSL in Python 3. Z ukazom `bash tests/database.sh` izvedeta samo preizkuse PHP in baze. Oba načina uporabljata začasno instanco MySQL in po koncu odstranita testne podatke. Lokalna baza `zrno` ostane nespremenjena.

V [poročilu o preizkusih](docs/PREIZKUSI-2026-12-17.md) so rezultati, ločen preizkus v Firefoxu in odprte težave lokalne namestitve.

## Delo v paru

Vsako funkcionalnost razvijajta na svoji veji `feature/...` in jo združita prek pull requesta. Pred delom, ki hkrati vpliva na Android in PHP, uskladita podatkovni model in predlog API-ja v [docs/API.md](docs/API.md).
