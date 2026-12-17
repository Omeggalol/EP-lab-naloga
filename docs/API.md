# Predlog REST API-ja

Bralni katalog vrača seznam in podrobnosti kav. Preostale poti so dogovor za nadaljnjo implementacijo. Odgovori uporabljajo JSON in UTF-8. Cene se prenašajo kot decimalni nizi v evrih.

| Metoda | Pot | Namen |
| --- | --- | --- |
| GET | `/api/coffees` | Seznam aktivnih kav |
| GET | `/api/coffees/{id}` | Podrobnosti aktivne kave z njenimi slikami |
| POST | `/api/login` | Ustvari sejo za kupca |
| POST | `/api/logout` | Konča sejo |
| GET, PATCH | `/api/profile` | Prikaz in urejanje lastnega profila |
| GET | `/api/cart` | Trenutna košarica |
| PUT, DELETE | `/api/cart/items/{coffeeId}` | Nastavi količino ali odstrani izdelek |
| POST, GET | `/api/orders` | Oddaja naročila in pregled lastnih naročil |
| GET | `/api/orders/{id}` | Podrobnosti lastnega naročila |

Primer odgovora `GET /api/coffees/1`:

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

Primera Apache v `infra/apache/` z modulom `rewrite` omogočata krajše poti iz tabele. Pri lokalnem vzdevku brez tega pravila lahko uporabiš `index.php/api/coffees` in `index.php/api/coffees/{id}`.

Profil, košarica in naročila zahtevajo sejo kupca. Spletni in Android odjemalec predstavljata iste postavke košarice, ki jih hrani baza.
