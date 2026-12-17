# Preizkusi trgovine Zrno · 17. 12. 2026

Veja `feature/captcha` izhaja iz `feature/shop-api` pri različici `aa0362b`. Vključuje spletno trgovino in strežniški API za Android.

**Rezultat po popravkih.** Uspelo je vseh 225 preverjanj PHP in baze. V 420 zahtevah je strežnik vrnil pričakovane odgovore, tudi pri namerno napačnih vnosih. Od tega je bilo 396 zahtev HTTPS in 24 HTTP. En scenarij, na primer registracija, obsega več zahtev.

## Kaj je še odprto

| Ugotovitev | Kaj je treba urediti |
| --- | --- |
| Lokalni Apache za `localhost` | OpenSSL s potrdilom `/etc/apache2/ssl/epca.crt` vrne kodo 21. Izdajatelj strežniškega potrdila se razlikuje od navedene lokalne CA. Z osebo B uskladita strežniško potrdilo in verigo zaupanja pred uporabo pravih podatkov. |
| Štiri dodatne kave brez slik | Lokalna stran in API prikažeta 34 kav. Pri Brazilija Santos, Kolumbija Huila, Etiopija Sidamo in Gvatemala Antigua se prikaže nadomestni prikaz. Če ostanejo v ponudbi, jim dodajta slike. Vseh 30 kav iz `seed.sql` ima delujoče slike. |
| Android in osebje | Ta veja ima za Android datoteko README, za vmesnik osebja pa prazni mapi. Odjemalca Android, prijave z osebnim certifikatom in postopka obdelave naročila v vmesniku prodajalca še ni bilo mogoče preizkusiti. |

Na lokalnem Apacheju so bili izvedeni samo bralni obiski javnih strani. Za ta pregled je odjemalec uporabil neposredno potrdilo strežnika. Pregled je potrdil dostopnost registracije, slike CAPTCHA, skripte in vseh 34 podrobnih prikazov na spletu ter prek API-ja. Težava z zaupanjem lokalni CA ostaja. Lokalna baza in nastavitve strežnika so ostale nespremenjene.

## Ponovitev samodejnih testov

V korenu projekta zaženi brez `sudo`.

```sh
bash tests/database.sh --all
```

Na preizkušenem Ubuntuju sta bila nameščena PHP 8.5.4 in MySQL 8.4.13. Za spletni del potrebuješ še Python 3, OpenSSL in Apache z omogočenim modulom PHP. Zadostuje standardna knjižnica Pythona. Ob prvi nepričakovani napaki se skripta ustavi z izhodno kodo, različno od nič. Pri uspehu na koncu izpiše število preverjenih zahtev.

- [Osnovni sklop](../tests/database.sh) lahko zaženeš tudi brez `--all`. Ustvari začasni MySQL brez omrežnega dostopa. Preveri shemo in podatke, nato zažene teste za posamezne dele aplikacije.
- [Spletni sklop](../tests/https.sh) z možnostjo `--all` pripravi drugo, svežo bazo na isti instanci in kopijo spletne kode brez `web/config/local.php`. Začasni Apache posluša na dveh lokalnih vratih. Uporablja začasno potrdilo, ki ga [testni odjemalec](../tests/https.py) preveri.
- Odjemalec za pravilno registracijo prebere kodo samo iz svoje začasne testne seje. PHP aplikacija uporablja običajno preverjanje CAPTCHA. Na koncu se začasni procesi ustavijo, podatki, potrdilo in seje se odstranijo.

## Kaj pokrivajo testi

| Del | Preverjeno |
| --- | --- |
| Baza in PDO | Uvoz sheme, omejitve, povezave, ponoven uvoz slik ter razveljavitev neuspešne registracije in naročila. |
| Katalog | Seznam, podrobnosti in slike vseh 30 kav, cene, iskanje z izključitvijo besede, filtri, razvrščanje, prazen rezultat in neznana kava. |
| [CAPTCHA](14-captcha.md) in registracija | Slika PNG, začetne ničle, čas poteka, napačna in manjkajoča koda, ponovitev, tuja seja, več zavihkov, osvežitev, CSRF, različni gesli in podvojena e-pošta. |
| Račun | Prijava in odjava, deaktivirana stranka, sprememba seje, urejanje profila na spletu in prek API-ja, trenutno in novo geslo. |
| Košarica | Dodajanje, količine in meje, odstranitev, praznjenje, umaknjeni izdelki, ločitev strank in usklajenost dveh sej. |
| Predračun in nakup | Sprememba količine, cene, fotografije ali naslova, stari predračun in dvojna oddaja. Sočasna potrditev v brskalniški in API seji je ustvarila eno naročilo. |
| Zgodovina | Ujemanje zneskov in postavk, prikaz statusa in zavrnjen dostop do naročil druge stranke. |
| Poti in protokol | Preusmeritve na HTTPS, piškotki, metode HTTP, oblike JSON in nakup na poteh `/api/`, `/index.php/api/` in `/trgovina/index.php/api/`. |

## Ločen preizkus v Firefoxu

V Firefoxu 157.0.1 sem preizkusil registracijo pri širinah 320, 390, 500 in 1280 slikovnih pik. Pri 390 pikah sem opravil tudi prijavo, iskanje z AJAX, ogled izdelka, nakup, ogled naročila in profila ter odjavo. Na preverjenih straneh ni bilo vodoravnega drsenja. Ozka širina v Firefoxu simulira velikost zaslona telefona in ne vključuje preizkusa Android aplikacije.

Za ponovitev odpri registracijo in dvakrat klikni **Nova slika**. Z JavaScriptom se zamenja samo slika s poljem za vnos, ostali podatki in gesli ostanejo. Brez JavaScripta se obrazec znova naloži in gesli se izpraznita. Ta preizkus v brskalniku je ločen od ukaza `--all`.

## Napake, ki smo jih odpravili

1. Po osvežitvi CAPTCHA je Firefox za ime `captcha` našel skupino in vnosno polje. Skripta zdaj neposredno izbere vnosno polje. Preverjeno s ponovnimi kliki in ohranitvijo vnosa.
2. Ponovna odstranitev iz drugega zavihka je še enkrat sporočila uspeh. Krmilnik zdaj preveri rezultat izbrisa in izpiše »Kave ni več v košarici.«
3. Pri starem predračunu je uporabnik dobil golo sporočilo. Odgovor še vedno nosi HTTP 403, zdaj pa ima povezavo **Nazaj v košarico**. Veljavni predračun v drugem zavihku ostane uporaben.

Za zadnji dve napaki so [opisani koraki za ponovitev](ODPRTE-TEZAVE.md). Samodejno ju preveri funkcija `two_tabs()` v [tests/https.py](../tests/https.py).
