# REST API za Android

Na veji `feature/shop-api` delujejo katalog, prijava, odjava, profil, košarica, oddaja naročila in zgodovina nakupov. Odgovori uporabljajo JSON in UTF-8. Cene se prenašajo kot decimalni nizi v evrih.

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
| GET | `/api/cart` | Vrne košarico prijavljene stranke in žeton za spremembe |
| PUT | `/api/cart/items/{coffeeId}` | Doda kavo ali nastavi njeno končno količino |
| DELETE | `/api/cart/items/{coffeeId}` | Odstrani eno vrsto kave |
| DELETE | `/api/cart` | Izprazni košarico |
| GET | `/api/checkout` | Pripravi predračun in naslov za dostavo |
| POST | `/api/orders` | Po potrditvi ustvari naročilo |
| GET | `/api/orders` | Vrne seznam lastnih naročil, od najnovejšega do najstarejšega |
| GET | `/api/orders/{id}` | Vrne podrobnosti izbranega naročila |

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

## Nakup in skupna košarica (A4 in A5)

Uporabi HTTPS in isti odjemalec s piškotkom `ZRNOSESSID` kot pri prijavi. Pri pošiljanju JSON nastavi `Content-Type: application/json`. Žetoni so v primerih skrajšani.

### 1. Prikaz in osveževanje košarice

Ob odprtju zaslona in ob kliku na **Osveži** pokliči `GET /api/cart`. Primer odgovora za dva kosa ene kave je prikazan spodaj.

```json
{
  "items": [
    {
      "coffeeId": 1,
      "name": "illy Classico Espresso",
      "weightGrams": 250,
      "active": true,
      "quantity": 2,
      "priceEur": "9.90",
      "subtotalEur": "19.80"
    }
  ],
  "totalEur": "19.80",
  "canCheckout": true,
  "cartToken": "84dc…"
}
```

Tudi prazna košarica vrne `cartToken`, ki ga potrebuješ za prvo dodajanje. **Ob osvežitvi zamenjaj prikaz z odgovorom strežnika.** Splet in aplikacija bereta isto košarico, vsak v svoji seji. Samodejno osveževanje ni potrebno.

### 2. Dodajanje, spreminjanje in odstranjevanje

Za izbrano kavo uporabi njen `id` iz kataloga. Primer za `PUT /api/cart/items/1` nastavi količino na 2. Če zahtevo ponoviš, ostaneta v košarici dva kosa.

```json
{"cartToken":"84dc…","quantity":2}
```

- Za gumb **+** pošlji trenutno količino, povečano za ena. Količina mora biti celo število od 1 do 65535.
- Za odstranitev uporabi `DELETE /api/cart/items/1`, za praznjenje pa `DELETE /api/cart`. Pošlji glavo `X-Cart-Token` z vrednostjo `cartToken` in prazno telo. API sprejme žeton tudi v objektu JSON.
- Po vsakem uspešnem PUT ali DELETE dobiš HTTP 200 in celotno trenutno košarico. Če je `active` enak `false`, ponudi samo odstranitev te kave. Njen znesek je izpuščen iz seštevka.

### 3. Predračun in potrditev

Če je `canCheckout` enak `true`, ob kliku na **Zaključi nakup** pokliči `GET /api/checkout`. Odgovor vsebuje `items` in `totalEur` v enaki obliki kot košarica. Dodatno vsebuje spodnji polji.

```json
{
  "delivery": {
    "name": "Ana Kos",
    "street": "Testna ulica",
    "houseNumber": "12a",
    "postalCode": "1000",
    "city": "Ljubljana"
  },
  "checkoutToken": "f70e…"
}
```

V dialogu pokaži naslov, izdelke, količine, cene in skupni znesek iz predračuna. Če stranka dialog zapre, košarica ostane. Šele ob kliku na **Potrdi naročilo** pokliči `POST /api/orders` s spodnjim telesom.

```json
{"checkoutToken":"f70e…"}
```

Ob uspehu strežnik vrne **HTTP 201**, izprazni košarico in dodeli številko naročila. Prikaži številko in osveži košarico.

```json
{"id":42,"status":"pending","totalEur":"19.80"}
```

| HTTP | `code` | Odziv aplikacije |
| --- | --- | --- |
| 401 | `not_logged_in` | Ponudi prijavo. |
| 403 | `invalid_token` | Za spremembe košarice znova pridobi `cartToken`. Pri oddaji preveri košarico in odpri nov predračun. |
| 404 | `coffee_not_found` | Preveri ID in osveži ponudbo kav. |
| 409 | `cannot_checkout` | Košarica je prazna ali vsebuje umaknjeno kavo. Osveži košarico. |
| 409 | `checkout_changed` | Prikaži posodobljen predračun in počakaj, da ga stranka znova potrdi. |
| 422 | `invalid_quantity` | Popravi količino. Za odstranitev uporabi DELETE. |

[Preizkus z dvema sejama in razlaga za zagovor](12-api-nakup.md)

## Zgodovina naročil (A6)

Za oba klica GET uporabi HTTPS in sejni piškotek `ZRNOSESSID` iz prijave. Telo zahteve je prazno. ID stranke določi strežnik iz seje.

### Seznam naročil

Ob odprtju zaslona **Moja naročila** pokliči `GET /api/orders`. Odgovor HTTP 200 je seznam. Če stranka še nima naročil, dobiš `[]`. Za vsako naročilo prikaži številko, čas, oznako stanja in skupni znesek.

```json
[
  {
    "id": 42,
    "createdAt": "2026-12-17 12:30:00",
    "status": "pending",
    "statusLabel": "Oddano",
    "totalEur": "19.80"
  }
]
```

`createdAt` je čas oddaje iz baze v obliki `YYYY-MM-DD HH:MM:SS`. Naročila so urejena po padajočem času oddaje. Pri enakem času je prvo naročilo z večjo številko. Za prikaz uporabi `statusLabel`, za razlikovanje [štirih stanj](09-moja-narocila.md) pa `status`.

### Podrobnosti naročila

Ob izbiri vrstice vstavi njen `id` v pot, na primer `GET /api/orders/42`. Isti ID dobiš tudi ob uspešni oddaji naročila. Podrobnosti vsebujejo še naslov za dostavo in kupljene kave.

```json
{
  "id": 42,
  "createdAt": "2026-12-17 12:30:00",
  "status": "pending",
  "statusLabel": "Oddano",
  "totalEur": "19.80",
  "delivery": {
    "name": "Ana Kos",
    "street": "Testna ulica",
    "houseNumber": "12a",
    "postalCode": "1000",
    "city": "Ljubljana"
  },
  "items": [
    {
      "coffeeId": 1,
      "name": "illy Classico Espresso",
      "quantity": 2,
      "priceEur": "9.90",
      "subtotalEur": "19.80"
    }
  ]
}
```

Prikaži ime kave, ceno na kos in naslov iz tega odgovora. Ohranijo se tudi po spremembah v katalogu ali profilu. Stanje naročila je vedno trenutno. Ob HTTP 401 ponudi prijavo. Če je številka neveljavna, naročilo ne obstaja ali pripada drugi stranki, dobiš HTTP 404 in `order_not_found`.

[Preizkus zgodovine s curl in razlaga za zagovor](13-api-narocila.md)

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
