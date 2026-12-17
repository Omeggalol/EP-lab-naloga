# Odprte težave pri nakupu

> [!IMPORTANT]
> **Vse tri težave pri nakupu so odpravljene.** Prvo smo odpravili na veji `feature/shop-api`, drugi dve na `feature/captcha`. Lokalna težava s potrdilom HTTPS je opisana v [poročilu o preizkusih](PREIZKUSI-2026-12-17.md).

Pregled se nanaša na [košarico, predračun in oddajo naročila](POROCILO-2026-12-17.md). Za ponavljanje uporabi testni račun in ločeno testno bazo.

## 1. Sprememba fotografije prekine nakup

- [x] Odpravljeno in preverjeno v [testu nakupa prek API-ja](../tests/api-cart.php).

**Kako ponoviti.** Odpri predračun. V testni bazi spremeni samo pot do prve fotografije ene od izbranih kav. V odprtem predračunu klikni **Potrdi naročilo**.

**Popravek.** [OrderDB::getPreview()](../web/model/OrderDB.php) iz postavk predračuna izloči pot do slike (`path`) in povezavo do kave (`slug`). Pred tem je že sprememba fotografije sprožila odgovor HTTP 409.

**Preizkus po popravku.** Po zamenjavi slike mora prvi klik ustvariti eno naročilo. Sprememba cene, količine ali naslova mora še vedno zahtevati nov pregled. Umaknjene kave se ne sme naročiti.

## 2. Stari predračun v drugem zavihku uporabnika pusti brez povezave nazaj

- [x] Odpravljeno in preverjeno v [preizkusu dveh zavihkov](../tests/https.py).

**Kako ponoviti.** V prvem zavihku odpri predračun. V drugem zavihku istega brskalnika spremeni količino, klikni **Posodobi** in nato **Zaključi nakup**, da se odpre nov predračun. V prvem zavihku potrdi starega.

**Popravek.** [OrderController::add()](../web/controller/shop/OrderController.php) še vedno zavrne stari žeton s HTTP 403. Zdaj prikaže [stran s pojasnilom in povezavo nazaj](../web/view/shop/checkout-expired.php).

**Preizkus po popravku.** Stari obrazec ne sme ustvariti naročila. Povezava mora odpreti košarico z novo količino. Po pregledu in veljavni potrditvi mora nastati eno naročilo.

## 3. Ponovna odstranitev izpiše napačno obvestilo

- [x] Odpravljeno in preverjeno v [preizkusu dveh zavihkov](../tests/https.py).

**Kako ponoviti.** V dveh zavihkih odpri isto košarico. V prvem odstrani kavo. Brez osvežitve drugega zavihka tam še enkrat klikni **Odstrani** pri isti kavi.

**Popravek.** [CartDB::remove()](../web/model/CartDB.php) po stavku `DELETE` z `rowCount()` preveri, ali se je vrstica res izbrisala. [CartController::change()](../web/controller/shop/CartController.php) glede na rezultat izbere obvestilo.

**Preizkus po popravku.** Prvi klik potrdi odstranitev. Drugi pokaže osveženo košarico in sporočilo »Kave ni več v košarici.« Preostale postavke in košarica druge stranke ostanejo nespremenjene.
