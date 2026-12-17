# 07 · Nakupovalna košarica

Na veji `feature/cart` lahko prijavljena stranka dodaja kave, spreminja količine, odstrani posamezno kavo ali izprazni košarico. Vse postavke se shranjujejo v obstoječi tabeli `cart_items`. Naročilo nastane šele ob [potrditvi nakupa](08-zakljucek-nakupa.md).

> [!IMPORTANT]
> **Za zagovor** · [Zakaj košarica potrebuje žeton CSRF in kaj zahtevajo navodila?](POMEMBNO-varnost.md)

## Preizkus v brskalniku

1. [Prijavi se](https://localhost/netbeans/EP-lab-naloga/web/public/index.php/login) s testnim računom. Zgoraj klikni **Košarica**. Za spodnji primer uporabi račun s prazno košarico.
2. V katalogu poišči `illy` in pri kavi **illy Classico Espresso** klikni **V košarico**. Pri vzorčnih podatkih je cena za en kos 9,90 €.
3. V košarici klikni ime kave. Na podrobnostih jo dodaj še enkrat. Zdaj je v isti vrstici količina 2 in znesek 19,80 €. Osvežitev strani ohrani količino.
4. Dodaj še **Lavazza Qualità Oro** za 29,90 €. Skupaj dobiš 49,70 €. Pri prvi kavi spremeni količino na 3 in klikni **Posodobi**. Skupni znesek je zdaj 59,60 €.
5. Odjavi se in se ponovno prijavi. V [košarici](https://localhost/netbeans/EP-lab-naloga/web/public/index.php/cart) te čakajo isti izdelki. Drugi račun ima svojo košarico.
6. Ob prvi kavi klikni **Odstrani**. Ostane samo Lavazza za 29,90 €. Z **Izprazni košarico** odstraniš še preostale postavke.

## Primerjava s peto vajo

V [primeru s knjigami](../vaje/index%20%281%29.php) obrazec z metodo POST pošlje polje `do`. Funkcija `filter_input_array()` preveri vhodne podatke, `switch` pa izbere dejanje. Enako naredi [CartController::change()](../web/controller/shop/CartController.php). Razdelitev na model, pogled in krmilnik sledi [primeru MVC](../vaje/mvc%20%281%29.zip).

| Gumb | Vrednost polja `do` | Kaj naredi [CartDB](../web/model/CartDB.php) |
| --- | --- | --- |
| V košarico | `add_into_cart` | Doda en kos. Če postavka že obstaja, poveča količino za ena. |
| Posodobi | `update_cart` | Nastavi izbrano količino od 1 do 65535, kolikor dopušča `SMALLINT UNSIGNED`. |
| Odstrani | `remove_from_cart` | Izbriše samo izbrano kavo te stranke. |
| Izprazni košarico | `purge_cart` | Izbriše vse postavke te stranke. |

Na vajah so bile količine v `$_SESSION["cart"]`. V Zrnu iz seje dobimo ID prijavljene stranke, količine pa preberemo iz MySQL. Zato odjava ohrani vsebino košarice. [API za Android](12-api-nakup.md) uporablja iste vrstice v bazi.

**Zakaj se ponovljena kava pojavi samo enkrat?** Primarni ključ tabele je par `(customer_id, coffee_id)`. Če stranka 7 dvakrat doda kavo 3, prvi klik ustvari vrstico `(7, 3, 1)`. Pri drugem kliku MySQL z `ON DUPLICATE KEY UPDATE` spremeni količino na 2. Druga stranka lahko isto kavo doda neodvisno.

## Pot zahteve

1. [index.php](../web/public/index.php) za pot `index.php/cart` zahteva HTTPS in aktivno prijavljeno stranko. Obiskovalca brez prijave preusmeri na prijavni obrazec.
2. [Gumb za dodajanje](../web/view/shop/add-to-cart.php) pošlje dejanje, ID kave in žeton CSRF. Krmilnik preveri žeton in podatke. ID stranke vzame iz seje, cene pa iz tabele `coffees`.
3. Po uspešnem POST sledi preusmeritev HTTP 303 na GET košarice. Osvežitev ponovi samo prikaz.
4. `CartDB::summary()` pomnoži ceno v centih s količino in sešteje postavke. [Pogled košarice](../web/view/shop/cart.php) prikaže zneske v evrih. Če prodajalec kavo umakne iz ponudbe, ji ostane gumb **Odstrani**, njena cena pa se izpusti iz seštevka. Pred zaključkom nakupa jo mora stranka odstraniti.

## Preverjanje v Workbenchu

V shemi `zrno` zaženi spodnjo poizvedbo z e-poštnim naslovom svojega testnega računa. Po spremembi količine jo ponovi in primerjaj rezultat s prikazom na strani.

```sql
SELECT c.name, ci.quantity, c.price_eur, c.active,
       IF(c.active = 1, ci.quantity * c.price_eur, 0) AS subtotal_eur
FROM cart_items ci
JOIN users u ON u.id = ci.customer_id
JOIN coffees c ON c.id = ci.coffee_id
WHERE u.email = 'ana@example.test'
ORDER BY c.name;
```

Iz korena projekta zaženi `bash tests/database.sh`. [Test košarice](../tests/cart.php) v ločeni bazi preveri tudi dve različni stranki, umik kave iz prodaje, spremembo cene in to, da urejanje košarice še ne ustvari naročila.
