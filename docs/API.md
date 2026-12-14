# Predlog REST API-ja

Poti so dogovor za implementacijo. Najprej izdelajta bralni katalog, ki ga Android uporabi za seznam in podrobnosti kave. Odgovori uporabljajo JSON in UTF-8. Cene se prenašajo kot decimalni nizi v evrih.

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

Za napake naj API vrne ustrezno HTTP kodo in objekt z lastnostma `code` in `message`. Profil, košarica in naročila zahtevajo sejo kupca. Spletni in Android odjemalec predstavljata iste postavke košarice, ki jih hrani baza.
