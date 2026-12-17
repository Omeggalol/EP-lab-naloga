# REST API za Android

Na veji `feature/shop-api` delujejo katalog, prijava, odjava in urejanje profila. Odgovori uporabljajo JSON in UTF-8. Cene se prenašajo kot decimalni nizi v evrih.

## Poti, ki jih lahko že uporabiš

| Metoda | Pot | Namen |
| --- | --- | --- |
| GET | `/api/coffees` | Seznam aktivnih kav |
| GET | `/api/coffees/{id}` | Podrobnosti aktivne kave z njenimi slikami |
| POST | `/api/login` | Ustvari sejo za kupca |
| POST | `/api/logout` | Konča sejo |
| GET | `/api/profile` | Vrne lastni profil, pošte in žetona za urejanje |
| PATCH | `/api/profile` | Spremeni izbrana polja in vrne posodobljen profil |
| POST | `/api/profile/password` | Preveri trenutno geslo in shrani novo |

Če ima Apache že nastavljena pravila iz [default-ssl.conf](../infra/apache/default-ssl.conf), lahko uporabiš kratke poti iz tabele. Brez novih pravil dodaj `index.php` pred `/api`, na primer `https://zrno.local/index.php/api/login`. Pri vzdevku za NetBeans je pot `https://localhost/netbeans/EP-lab-naloga/web/public/index.php/api/login`.

## Prijava in odjava za osebo B

1. Na istem strežniku prek [spletne registracije](03-registracija.md) ustvari testno stranko. Uporabi naslov strežnika, ki ga Android doseže in za katerega velja potrdilo. Ime `localhost` na telefonu ali emulatorju pomeni napravo samo.
2. Za obe zahtevi uporabi HTTPS, metodo POST in glavo `Content-Type: application/json`. Obe zahtevi naj izvede isti odjemalec HTTP, ki shranjuje piškotke.
3. Na `/api/login` pošlji podatke testne stranke. Spodnje vrednosti so primer.

```json
{"email":"ana@example.test","password":"Test-kava-365"}
```

Ob uspehu dobiš HTTP 200 in sejni piškotek `ZRNOSESSID` v glavi `Set-Cookie`. Telo odgovora vsebuje ID stranke, ime in žeton za odjavo. V primeru je žeton skrajšan.

```json
{"id":7,"firstName":"Ana","logoutToken":"6b59…"}
```

4. V aplikaciji prikaži ime in za čas seje ohrani `logoutToken`. Pri `POST /api/logout` odjemalec ponovno pošlje piškotek. V telo dodaj **celoten žeton iz odgovora prijave**.

```json
{"logoutToken":"6b59…"}
```

5. Odjava vrne HTTP 200 in `{"loggedOut":true}`. Strežnik odstrani sejo in nastavi piškotku pretečen rok. Aplikacija počisti ime in žeton.

Napake imajo obliko `{"code":"invalid_credentials","message":"E-poštni naslov ali geslo ni pravilno."}`.

| HTTP | `code` | Kaj preveriti |
| --- | --- | --- |
| 400 | `invalid_json`, `missing_credentials` | Pošlji objekt JSON. Pri prijavi morata biti `email` in `password` niza. |
| 401 | `invalid_credentials` | Preveri e-pošto in geslo. Enak odgovor dobi deaktivirana stranka. |
| 401 | `not_logged_in` | Pri odjavi manjka veljavna seja. Preveri shranjevanje piškotka. |
| 403 | `https_required`, `invalid_token` | Uporabi HTTPS in pri odjavi žeton iz iste seje. |
| 405 | `method_not_allowed` | Uporabi POST. |
| 409 | `already_logged_in` | Pred ponovno prijavo se odjavi. |
| 415 | `json_required` | Nastavi `Content-Type: application/json`. |
| 503 | `account_unavailable` | Preveri delovanje strežnika in baze. |

[Preizkus s curl in razlaga seje za zagovor](10-api-prijava.md)

## Profil stranke (A2)

Po prijavi pri vseh treh zahtevah uporabi HTTPS in isti odjemalec s piškotkom `ZRNOSESSID`. Pri PATCH in POST dodaj glavo `Content-Type: application/json`. V primerih sta žetona skrajšana. V aplikaciji pošlji celotni vrednosti.

### GET /api/profile

Zahteva nima telesa. Strežnik iz seje ugotovi, katera stranka je prijavljena. Primer odgovora HTTP 200 s skrajšanim seznamom pošt je prikazan spodaj.

```json
{
  "id": 7,
  "firstName": "Ana",
  "lastName": "Kos",
  "email": "ana@example.test",
  "street": "Testna ulica",
  "houseNumber": "12a",
  "postalCode": "1000",
  "city": "Ljubljana",
  "postalCodes": [
    {"code": "1000", "city": "Ljubljana"},
    {"code": "2000", "city": "Maribor"}
  ],
  "profileToken": "a978…",
  "passwordToken": "31be…"
}
```

### PATCH /api/profile

Pošlji `profileToken` in vsaj eno spremenjeno polje. Dovoljena so `firstName`, `lastName`, `email`, `street`, `houseNumber` in `postalCode`. Vse vrednosti so nizi. Za izbiro pošte uporabi `postalCodes` in pošlji samo izbrani `code` v polju `postalCode`. Strežnik določi kraj.

```json
{"profileToken":"a978…","houseNumber":"8b","postalCode":"2000"}
```

Odgovor HTTP 200 ima enako obliko kot pri GET. V tem primeru sta posodobljena hišna številka in pošta, kraj je Maribor. Če stranka spremeni e-pošto, ob naslednji prijavi uporabi nov naslov.

### POST /api/profile/password

Na ločenem obrazcu zahtevaj trenutno geslo in dvakrat novo geslo. Novo geslo mora biti drugačno od trenutnega, dolgo vsaj 8 znakov in največ 72 bajtov. Ohranijo se tudi začetni in končni presledki.

```json
{
  "passwordToken": "31be…",
  "currentPassword": "Test-kava-365",
  "newPassword": "Novo-testno-geslo-42",
  "passwordConfirmation": "Novo-testno-geslo-42"
}
```

Ob uspehu dobiš HTTP 200 in `{"passwordChanged":true}`. **Odjemalec mora shraniti nov piškotek iz glave `Set-Cookie`.** Stranka ostane prijavljena. Za naslednjo spremembo gesla pridobi nov `passwordToken` z GET.

| HTTP | `code` | Odziv aplikacije |
| --- | --- | --- |
| 400 | `invalid_fields` | Preveri imena in tipe polj. Pri PATCH pošlji samo žeton in spremenjena polja. |
| 401 | `not_logged_in` | Ponudi prijavo. Preveri tudi shranjevanje sejnega piškotka. |
| 403 | `invalid_token` | Znova naloži profil in uporabi žeton za pravo dejanje. |
| 409 | `email_taken` | Povej stranki, da je naslov že zaseden. |
| 422 | `invalid_profile`, `invalid_password` | Prikaži sporočilo iz polja `message`. |

[Preizkus profila s curl in razlaga kode](11-api-profil.md)

## Katalog

Primer odgovora na `GET /api/coffees/1` je prikazan spodaj.

```json
{
  "id": 1,
  "name": "illy Classico Espresso",
  "origin": "Brazilija",
  "roast": "srednje",
  "weightGrams": 250,
  "priceEur": "9.90",
  "images": []
}
```

Seznam vrne tabelo objektov s polji `id`, `name`, `origin`, `roast`, `weightGrams` in `priceEur`. Podrobnosti dodajo `description` in `images`. Vsaka slika ima `path` in `alt_text`. Pot slike je relativna glede na osnovni spletni naslov Zrna.

Za manjkajočo ali neaktivno kavo API vrne `404`. Za drugo metodo na obeh poteh vrne `405` in glavo `Allow: GET`. Napake imajo polji `code` in `message`.

## Načrtovane poti

Te poti še čakajo na izvedbo. Uporabljale bodo sejo prijavljene stranke in isto košarico v bazi kot spletna trgovina.

| Metoda | Pot | Namen |
| --- | --- | --- |
| GET | `/api/cart` | Trenutna košarica |
| PUT, DELETE | `/api/cart/items/{coffeeId}` | Nastavi količino ali odstrani izdelek |
| POST, GET | `/api/orders` | Oddaja naročila in pregled lastnih naročil |
| GET | `/api/orders/{id}` | Podrobnosti lastnega naročila |
