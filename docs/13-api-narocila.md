# 13 · Zgodovina naročil prek API-ja (A6)

Oseba A je pripravila dve poti za branje naročil. Oseba B v Androidu prikaže seznam in ob izbiri vrstice odpre podrobnosti. [Primera JSON](API.md#zgodovina-naročil-a6) prikazujeta polja za oba zaslona.

## Preizkus v terminalu

V istem terminalu nadaljuj po [prijavi](10-api-prijava.md) ali [oddaji naročila](12-api-nakup.md), preden se odjaviš. Spremenljivke `api`, `ca` in `piskotki` so iz primera prijave.

### 1. Prikaži svoja naročila

```bash
curl --cacert "$ca" --cookie "$piskotki" "$api/orders"
```

Pri novem računu pričakuj `[]`. Če si pravkar oddal naročilo, primerjaj njegovo številko in znesek s prvo vrstico seznama. Isti podatki se prikažejo tudi na spletni strani [Moja naročila](09-moja-narocila.md).

### 2. Odpri podrobnosti

Vpiši številko iz polja `id` izbrane vrstice.

```bash
read -r -p 'Številka naročila ' narocilo
curl --cacert "$ca" --cookie "$piskotki" "$api/orders/$narocilo"
```

Preveri naslov, seznam kav in skupni znesek. Pri dveh kosih po 9,90 € je znesek postavke 19,80 €. Če se je cena v katalogu pozneje spremenila, v naročilu še vedno vidiš prvotno ceno.

Za preizkus z dvema testnima računoma se [odjavi](10-api-prijava.md) in prijavi z drugim računom. Ponovi drugi korak s številko naročila prve stranke. Pričakuj HTTP 404 in kodo `order_not_found`.

## Kako bi to razložil na zagovoru

- **Izbira dejanja.** [index.php](../web/public/index.php) izbiro poti prepusti [CartApiControllerju](../web/controller/api/CartApiController.php). Podobno kot pri knjigah v [primeru MVC z vaj](../vaje/mvc%20%281%29.zip) GET brez številke vrne seznam, GET s številko pa en zapis. POST na `/api/orders` ostaja namenjen potrditvi nakupa.
- **Lastništvo.** Številka naročila pride iz poti, ID prijavljene stranke pa iz seje. [OrderDB::get()](../web/model/OrderDB.php) pred branjem postavk preveri oba pogoja, `id = :id AND customer_id = :customer_id`. Če katerikoli manjka, API ne razkrije niti obstoja tujega naročila.
- **Podatki ob nakupu.** Naslov je shranjen v `orders`, ime kave, količina in cena na kos pa v `order_items`. Za prikaz se uporabi trenutno stanje iz `orders.status`. Če prodajalec potrdi naročilo, stranka ob osvežitvi vidi oznako **Potrjeno**.

Ukaz `bash tests/database.sh` zažene tudi [preizkuse zgodovine prek API-ja](../tests/api-orders.php) v ločeni bazi.
