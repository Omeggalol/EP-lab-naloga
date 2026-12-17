# Odprte težave pri nakupu

> [!IMPORTANT]
> **Odprti sta še težavi 2 in 3.** Prvo smo odpravili na veji `feature/shop-api` pri povezovanju spletnega nakupa in API-ja.

Pregled se nanaša na [košarico, predračun in oddajo naročila](POROCILO-2026-12-17.md). Za ponavljanje uporabi testni račun in ločeno testno bazo.

## 1. Sprememba fotografije prekine nakup

- [x] Odpravljeno in preverjeno v [testu nakupa prek API-ja](../tests/api-cart.php).

**Kako ponoviti.** Odpri predračun. V testni bazi spremeni samo pot do prve fotografije ene od izbranih kav. V odprtem predračunu klikni **Potrdi naročilo**.

**Popravek.** [OrderDB::getPreview()](../web/model/OrderDB.php) iz postavk predračuna izloči pot do slike (`path`) in povezavo do kave (`slug`). Pred tem je že sprememba fotografije sprožila odgovor HTTP 409.

**Preizkus po popravku.** Po zamenjavi slike mora prvi klik ustvariti eno naročilo. Sprememba cene, količine ali naslova mora še vedno zahtevati nov pregled. Umaknjene kave se ne sme naročiti.

## 2. Stari predračun v drugem zavihku uporabnika pusti brez povezave nazaj

- [ ] **Nižja prioriteta** · Pri neveljavnem žetonu prikaži povezavo do košarice.

**Kako ponoviti.** V prvem zavihku odpri predračun. V drugem zavihku istega brskalnika spremeni količino, klikni **Posodobi** in nato **Zaključi nakup**, da se odpre nov predračun. V prvem zavihku potrdi starega.

**Kaj se zgodi.** Strežnik pravilno zavrne stari žeton s HTTP 403. Prikaže samo besedilo brez navigacije.

**Kje popraviti.** [OrderController::add()](../web/controller/shop/OrderController.php) ob napaki izpiše sporočilo z `echo`. Uporabi pogled z glavo strani, pojasnilom in povezavo **Nazaj v košarico**. Ohrani preverjanje žetona CSRF.

**Preizkus po popravku.** Stari obrazec ne sme ustvariti naročila. Povezava mora odpreti košarico z novo količino. Po pregledu in veljavni potrditvi mora nastati eno naročilo.

## 3. Ponovna odstranitev izpiše napačno obvestilo

- [ ] **Nižja prioriteta** · Obvestilo o uspehu prikaži samo po dejanskem izbrisu.

**Kako ponoviti.** V dveh zavihkih odpri isto košarico. V prvem odstrani kavo. Brez osvežitve drugega zavihka tam še enkrat klikni **Odstrani** pri isti kavi.

**Kaj se zgodi.** Tudi drugič se izpiše »Kava je odstranjena iz košarice.« Drugi izbris ni spremenil nobene vrstice.

**Kje popraviti.** V [CartDB::remove()](../web/model/CartDB.php) preveri `rowCount()` po stavku `DELETE`, podobno kot pri `update()`. V [CartController::change()](../web/controller/shop/CartController.php) uporabi rezultat pri izbiri obvestila.

**Preizkus po popravku.** Prvi klik potrdi odstranitev. Drugi pokaže osveženo košarico in sporočilo »Kave ni več v košarici.« Preostale postavke in košarica druge stranke ostanejo nespremenjene.
