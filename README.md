# Zrno

Spletna trgovina s kavo za seminarsko nalogo pri predmetu Elektronsko poslovanje. Spletna in Android aplikacija bosta uporabljali isti katalog, košarico in naročila prek PHP strežnika in baze MySQL.

> [!IMPORTANT]
> **Za zagovor** · [Kaj zahtevajo navodila glede varnosti in zakaj uporabljamo CSRF?](docs/POMEMBNO-varnost.md) V zapiskih sta tudi primer iz košarice in preizkus v brskalniku.

Trgovina prikazuje aktivne kave iz MySQL. Glej [načrt dela](NACRT.md), [podatkovni model](docs/01-podatkovni-model.md) in [razlago kataloga s primeri za preizkus](docs/02-katalog.md). Prijavljena stranka lahko na strani kave [odda ali spremeni oceno](docs/18-ocene.md). Povprečje in število ocen sta vidna vsem.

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

3. Za delo z računom stranke uporabita [Apache za `zrno.local`](#apache-za-zrnolocal). Za ogled javnega kataloga zadošča tudi `php -S localhost:8000 -t web/public` in obisk [localhost:8000](http://localhost:8000/).

Če uporabljata obstoječ račun MySQL, lahko namesto skripte nastavita `ZRNO_DB_USER` in `ZRNO_DB_PASSWORD`. Privzeti naslov za povezavo prek okolja je `127.0.0.1:3306`, privzeta baza `zrno`. Naslov in ime baze lahko spremenita z `ZRNO_DB_HOST`, `ZRNO_DB_PORT` in `ZRNO_DB_NAME`.

### Nadgradnja obstoječe baze naročil

Če ima tabela `orders` še stolpec `delivery_city`, pred prvim nakupom z novo kodo ustavi oddajanje naročil in spreminjanje šifranta. V korenu projekta zaženi `bash database/migrations/order-post.sh`. Za kopijo in spremembo vnesi geslo skrbnika MySQL. Kopija ostane v lokalni mapi `database/dumps/`. Če se kraj razlikuje od šifranta, skripta ohrani stolpec. Pred ponovitvijo preveri razlike. Pri novi namestitvi je povezava že v shemi.

## Apache za `zrno.local`

1. Na Ubuntuju v `/etc/hosts` dodajta `127.0.0.1 zrno.local`. Apache mora imeti omogočeno obdelavo PHP in dostop do projekta. Njegov `DocumentRoot` bo `web/public`.

2. Za lokalni HTTPS potrebujeta javni strežniški certifikat `infra/apache/zrno.crt` in pripadajoči zasebni ključ `zrno.key`, ki si ga posredujeta zunaj Gita. Iz korena repozitorija izvedita spodnje ukaze. Pot do ključa v drugem ukazu prilagodita svoji mapi.

   ```sh
   sudo install -d -m 0755 /etc/apache2/ssl
   sudo install -o root -g root -m 0600 '/pot/do/zrno.key' /etc/apache2/ssl/zrno.key
   sudo install -o root -g root -m 0644 infra/apache/zrno.crt /etc/apache2/ssl/zrno.crt

   sudo install -o root -g root -m 0644 infra/apache/zrno-ca.crt /etc/apache2/ssl/zrno-ca.crt
   sed "s|/var/www/zrno/web/public|$PWD/web/public|g" infra/apache/000-default.conf |
     sudo tee /etc/apache2/sites-available/zrno.conf >/dev/null
   sed "s|/var/www/zrno/web/public|$PWD/web/public|g" infra/apache/default-ssl.conf |
     sudo tee /etc/apache2/sites-available/zrno-ssl.conf >/dev/null
   sudo a2enmod env rewrite ssl
   sudo a2ensite zrno.conf zrno-ssl.conf
   sudo apache2ctl configtest && sudo systemctl reload apache2
   ```

3. Konfiguracija uporablja vrata 443 za trgovino in dodatna vrata 8443 za prijavo osebja. Na javnih straneh brskalnik ne zahteva osebnega potrdila. Apache sam odpre dodatna vrata iz projektne konfiguracije.

4. Uvozita javno potrdilo `infra/apache/zrno-ca.crt` med zaupanja vredne certifikatne agencije v brskalniku. V Firefoxu je to **Settings → Privacy & Security → View Certificates → Authorities → Import**. Ob uvozu potrdita zaupanje za prepoznavanje spletnih mest. Zbirka XCA in zasebni ključ CA sta potrebna pri izdajanju potrdil in ostaneta zunaj Gita.

5. Odprita [HTTP katalog](http://zrno.local/) in [HTTPS katalog](https://zrno.local/). Klik na registracijo s kataloga HTTP mora odpreti obrazec na `https://zrno.local/index.php/register`. Tudi `curl` lahko preveri HTTPS z javnim potrdilom CA.

   ```sh
   curl -I http://zrno.local/index.php/register
   curl --cacert infra/apache/zrno-ca.crt -I https://zrno.local/
   ```

### Testni potrdili za osebje

V sveži bazi enkrat zaženi `php database/create-admin.php`. Skripta poveže račun `admin@example.test` s potrdilom `infra/apache/certs/zrno-admin.crt` in izpiše začetno geslo. Shrani ga zasebno. [Prijava osebja](docs/15-potrdila.md) zahteva e-pošto, geslo računa in osebno potrdilo istega uporabnika.

**Prehod s stare prijave samo s potrdilom.** Če račun že obstaja in nimaš njegovega gesla, v korenu projekta izvedi samo ukaz za ta račun. Vsak zagon **zamenja geslo** in izpiše vlogo, e-pošto in novo geslo. Uporabi ustrezno javno potrdilo, povezano z aktivnim uporabnikom v tvoji lokalni bazi. Ponoven uvoz baze ni potreben.

```sh
php database/set-staff-password.php infra/apache/certs/zrno-admin.crt
php database/set-staff-password.php infra/apache/certs/zrno-uporabnik1.crt
```

Za uvoz testnega potrdila v Firefox odprite **Settings → Privacy & Security → View Certificates → Your Certificates → Import**. Izberite `zrno-admin.pfx` ali `zrno-uporabnik1.pfx`. **Geslo za uvoz obeh testnih datotek je `admin`.** Za prijavo uporabi geslo računa. Oba uporabnika ga lahko spremenita v **Profil → Spremeni geslo**.

### Administracija

Po [prijavi](https://zrno.local/index.php/login) lahko v administraciji urediš svoj profil ter dodaš, urediš, deaktiviraš ali ponovno aktiviraš prodajalca. Pri dodajanju vnesi in ponovi začetno geslo ter izberi javno potrdilo `infra/apache/certs/zrno-uporabnik1.crt`. Nato lahko s pripadajočim PFX preveriš [prijavo prodajalca](https://zrno.local/index.php/login). [Navodila za preizkus in razlaga MVC](docs/16-administracija.md).

### Prodajalec

Na [prijavi](https://zrno.local/index.php/login) vnesi e-pošto in geslo prodajalca, nato izberi njegovo osebno potrdilo. Prodajalec lahko ureja svoj profil, stranke in kave, [dodaja in zamenja slike kave](docs/19-slike.md), aktivira ali deaktivira račune strank in kave ter obdela naročila. [Preizkus od dodajanja stranke do storna naročila](docs/17-prodajalec.md).

Za nalaganje slik PHP uporablja `fileinfo`. Pri novi namestitvi `database/setup.sh --apache` pripravi mapo za slike. Če že imaš delujočo lokalno bazo in Apache na Ubuntuju, po prevzemu sprememb v korenu projekta enkrat zaženi naslednja ukaza.

```sh
mkdir -p -m 0750 web/public/uploads
setfacl -m u:www-data:rwx web/public/uploads
```

## Preizkus

Za ročni preizkus prijave kupca uporabita [testni račun Janka Primer](docs/04-prijava.md#testni-račun-kupca).

Za celoten samodejni preizkus na Ubuntuju zaženita naslednji ukaz brez `sudo`.

```sh
bash tests/database.sh --all
```

Skripta preveri PHP in bazo, nato zažene ločen Apache ter pošlje zahteve trgovini in API-ju. Za spletni del potrebuje Apache z modulom PHP, OpenSSL in Python 3. Z ukazom `bash tests/database.sh` izvedeta samo preizkuse PHP in baze. Oba načina uporabljata začasno instanco MySQL in po koncu odstranita testne podatke. Lokalna baza `zrno` ostane nespremenjena.

V [poročilu o preizkusih](docs/PREIZKUSI-2026-12-17.md) so rezultati, ločen preizkus v Firefoxu in odprte težave lokalne namestitve.

## Delo v paru

Vsako funkcionalnost razvijajta na svoji veji `feature/...` in jo združita prek pull requesta. Pred delom, ki hkrati vpliva na Android in PHP, uskladita podatkovni model in predlog API-ja v [docs/API.md](docs/API.md).
