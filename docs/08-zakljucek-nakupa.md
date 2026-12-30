# 08 · Predračun in oddaja naročila

> [!IMPORTANT]
> **Zaključi nakup** odpre predračun. Šele **Potrdi naročilo** zapiše naročilo s stanjem `pending`. Takrat ga lahko prodajalec prevzame v obdelavo.

## Preizkus v brskalniku

1. [Prijavi se](https://localhost/netbeans/EP-lab-naloga/web/public/index.php/login) s testnim računom. V [košarico](https://localhost/netbeans/EP-lab-naloga/web/public/index.php/cart) dodaj dve pakiranji illy Classico Espresso in eno Lavazza Qualità Oro.
2. Klikni **Zaključi nakup**. Preveri naslov iz profila in skupno ceno. Pri vzorčnih podatkih je izračun **2 × 9,90 € + 1 × 29,90 € = 49,70 €**.
3. Klikni **Nazaj v košarico**. Vse kave ostanejo v košarici. Do tega trenutka v tabeli `orders` še ni novega naročila.
4. Znova odpri predračun in klikni **Potrdi naročilo**. Na strani prazne košarice se prikažeta številka naročila in obvestilo, da čaka na obdelavo. Osvežitev strani ne ponovi oddaje. V [Mojih naročilih](09-moja-narocila.md) lahko kadar koli preveriš stanje in podrobnosti nakupa.

Pri preizkusu na svojem Apacheju klik na **Potrdi naročilo** ustvari zapis v lokalni bazi `zrno`. Samodejni [test nakupa](../tests/checkout.php) poženeš iz korena projekta z `bash tests/database.sh`. Ta preizkus uporablja ločeno bazo.

## Kako je koda povezana z vajami

V [primeru MVC s knjigami](../vaje/mvc%20%281%29.zip) metoda `addForm()` prikaže obrazec, `add()` pa obdela oddajo. Pri nakupu uporabimo isti vzorec.

| Korak | Koda |
| --- | --- |
| GET `index.php/checkout` | [OrderController::addForm()](../web/controller/shop/OrderController.php) pokliče `prepareCheckout()`, ki shrani predračun in žeton v sejo. Enako naredi [API za Android](12-api-nakup.md). |
| Prikaz | [checkout.php](../web/view/shop/checkout.php) s preprosto zanko `foreach` izpiše kave, količine in zneske. Košarica in predračun uporabljata isti izračun v [CartDB::summary()](../web/model/CartDB.php). |
| POST `index.php/checkout` | Obrazec pošlje samo [žeton CSRF](POMEMBNO-varnost.md). `takePreview()` preveri in porabi žeton. `OrderController::add()` uporabi ID prijavljene stranke iz seje. |
| Zapis | [OrderDB::insert()](../web/model/OrderDB.php) znova prebere podatke iz baze in jih primerja s prikazanim predračunom. Po uspehu sledi preusmeritev HTTP 303 na košarico. |

## Zakaj uporabimo transakcijo

En klik povzroči tri povezane spremembe.

1. V `orders` vpišemo stranko in naslov za dostavo. MySQL nastavi začetno stanje `pending` in dodeli številko naročila.
2. Za vsako kavo v `order_items` vpišemo številko naročila, ID kave, ime, ceno na kos in količino. Če se kava pozneje podraži, ostane cena tega nakupa enaka.
3. Iz `cart_items` izbrišemo postavke te stranke.

`beginTransaction()` začne transakcijo. Če vsi zapisi uspejo, jih `commit()` potrdi skupaj. Če katera od operacij odpove, `rollBack()` razveljavi spremembe. Tako kupec ob napaki obdrži košarico.

## Kaj se zgodi ob spremembi med nakupom

Odpri predračun, nato v drugem zavihku spremeni količino v košarici. V prvem zavihku klikni **Potrdi naročilo**. Strežnik zazna razliko in prikaže nov predračun v pregled. Enako preveri cene in naslov. Pri prazni košarici ali umaknjeni kavi te vrne v košarico.

Med potrditvijo `FOR UPDATE` zaklene izbrane postavke, `FOR SHARE` pa med branjem zaščiti podatke za dostavo pred sočasnimi spremembami. Če isti kupec odda naročilo iz dveh sej, druga po prvi uspešni oddaji najde prazno košarico.

## Preverjanje v MySQL Workbenchu

V shemi `zrno` zamenjaj številko 42 s številko iz obvestila. Za zgornji primer pričakuj dve vrstici z istim ID-jem naročila, stanjem `pending` in zneskoma 19,80 € ter 29,90 €.

```sql
SELECT o.id, o.status, o.delivery_name, p.city AS delivery_city,
       i.coffee_name, i.quantity, i.unit_price_eur,
       i.quantity * i.unit_price_eur AS subtotal_eur
FROM orders o
JOIN postal_codes p ON p.code = o.delivery_postal_code
JOIN order_items i ON i.order_id = o.id
WHERE o.id = 42
ORDER BY i.coffee_name;
```
