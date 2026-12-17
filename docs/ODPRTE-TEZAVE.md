# Odprte težave pri nakupu

> [!IMPORTANT]
> **Vse tri težave smo ponovili 17. 12. 2026. Popravki še čakajo.** Pri vsaki je opisan tudi preizkus, po katerem lahko označimo opravilo kot zaključeno.

Pregled se nanaša na [košarico, predračun in oddajo naročila](POROCILO-2026-12-17.md). Za ponavljanje uporabi testni račun in ločeno testno bazo.

## 1. Sprememba fotografije prekine nakup

- [ ] **Srednja prioriteta** · Pri primerjavi predračunov izloči podatke, ki ne vplivajo na nakup.

**Kako ponoviti.** Odpri predračun. V testni bazi spremeni samo pot do prve fotografije ene od izbranih kav. V odprtem predračunu klikni **Potrdi naročilo**.

**Kaj se zgodi.** Strežnik vrne HTTP 409 in zahteva ponovno potrditev. Stranka vidi enak predračun kot prej.

**Kje popraviti.** [CartDB::getAll()](../web/model/CartDB.php) za prikaz košarice vrne tudi `path` in `slug`. [OrderDB::insert()](../web/model/OrderDB.php) primerja celotna predračuna. V `OrderDB::getPreview()` pripravi postavke brez teh dveh polj, da bosta prikaz in ponovni pregled ob oddaji uporabljala iste podatke.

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
