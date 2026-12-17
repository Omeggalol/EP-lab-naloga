# 09 · Moja naročila

V enajstem koraku na veji `feature/checkout` prijavljena stranka vidi svoja naročila, od najnovejšega do najstarejšega. Na seznamu so številka, čas oddaje, trenutno stanje in skupni znesek. Klik na vrstico odpre naslov za dostavo in kupljene kave s količinami ter cenami.

| Vrednost v `orders.status` | Prikaz | Pomen |
| --- | --- | --- |
| `pending` | Oddano | Stranka je oddala naročilo. Čaka na obdelavo. |
| `confirmed` | Potrjeno | Prodajalec je naročilo potrdil. |
| `cancelled` | Preklicano | Prodajalec je preklical še neobdelano naročilo. |
| `reversed` | Stornirano | Prodajalec je storniral že potrjeno naročilo. |

Stranka lahko stanje samo prebere. Spreminjanje stanja je naloga prodajalca.

## Preizkus v brskalniku

1. [Prijavi se](https://localhost/netbeans/EP-lab-naloga/web/public/index.php/login) s testnim računom. V glavi izberi [Moja naročila](https://localhost/netbeans/EP-lab-naloga/web/public/index.php/orders). Če še nimaš naročil, se prikaže povezava do kataloga.
2. Sledi [primeru nakupa](08-zakljucek-nakupa.md). Po oddaji odpri **Moja naročila**. Številka na vrhu seznama se mora ujemati s številko iz obvestila. Novo naročilo ima stanje **Oddano**.
3. Klikni vrstico in preveri naslov, količine ter zneske. Pri dveh pakiranjih po 9,90 € in enem po 29,90 € mora biti tako na seznamu kot v podrobnostih prikazano 49,70 €. Povezava **Vsa moja naročila** te vrne na seznam.
4. Kopiraj naslov strani s podrobnostmi. Odjavi se, prijavi se z drugim testnim računom in odpri kopirano povezavo. Stran vrne HTTP 404. V svojem seznamu drugi račun vidi samo lastne nakupe.

## Povezava z vajami

V [primeru MVC s knjigami](../vaje/mvc%20%281%29.zip) metoda `BooksController::index()` glede na parameter `id` izbere seznam ali podrobnosti. Enako naredi [OrderController::index()](../web/controller/shop/OrderController.php). Obe strani prikazujeta podatke z metodo GET prek HTTPS.

| Primer poti | Metoda v [OrderDB.php](../web/model/OrderDB.php) | Pogled |
| --- | --- | --- |
| `index.php/orders` | `getAll($customerId)` | [order-list.php](../web/view/shop/order-list.php) z zanko `foreach` prikaže naročila. |
| `index.php/orders?id=42` | `get($customerId, 42)` | [order-detail.php](../web/view/shop/order-detail.php) prikaže eno naročilo in njegove postavke. |

## Pomembno za zagovor

**Kako preprečimo dostop do tujega naročila?** Številko naročila dobimo iz povezave, ID stranke pa iz prijavljene seje. Poizvedba pred branjem postavk preveri oba pogoja.

```sql
WHERE id = :id AND customer_id = :customer_id
```

Če stranka 7 odpre naročilo 42, mora vrstica v tabeli `orders` vsebovati hkrati `id = 42` in `customer_id = 7`. Za neveljavno številko, tuje ali neobstoječe naročilo krmilnik vrne enak odgovor 404.

**Kaj se zgodi ob podražitvi kave ali selitvi stranke?** Iz `orders` preberemo naslov, shranjen ob oddaji. Iz `order_items` preberemo ime kave, količino in takratno ceno na kos. Zato sprememba profila, nova cena ali umik kave iz kataloga ne vplivajo na pretekli nakup. Na seznamu SQL z `SUM(quantity * unit_price_eur)` sešteje postavke vsakega naročila.

## Samodejni preizkus

Iz korena projekta zaženi `bash tests/database.sh`. [Test zgodovine](../tests/orders.php) v ločeni bazi pripravi dva računa in vsa štiri stanja. Preveri tudi vrstni red, dostop do tujih naročil ter ohranitev prvotnega naslova in cen.
