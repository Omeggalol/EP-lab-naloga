# 18 · Ocenjevanje kav (uporabniški vmesnik V4, 4 %)

V katalogu in na strani kave vsak obiskovalec vidi povprečje in število ocen. Če kave še nihče ni ocenil, se izpiše »Brez ocen«. Prijavljena stranka lahko izbere od ene do pet zvezdic. Predhodni nakup ni pogoj. Administrator in prodajalec vidita enak povzetek kot drugi obiskovalci.

## Primer za zagovor

1. Kot prva stranka se prijavi prek HTTPS. Poišči `illy` in odpri kavo brez ocen.
2. Izberi štiri zvezdice in klikni **Oceni kavo**. Stran pokaže »4,0 / 5 · 1 ocena«. Če jo osvežiš, še vedno obstaja en glas.
3. V zasebnem oknu se prijavi kot druga stranka in isti kavi daj pet zvezdic. Povprečje je zdaj (4 + 5) / 2 = 4,5.
4. V prvem oknu izberi eno zvezdico in klikni **Spremeni oceno**. Povprečje postane (1 + 5) / 2 = 3,0. Glasova sta še vedno dva. **Nazaj na kave** ohrani iskanje in na kartici pokaže novo povprečje.

Pri ročnem preizkusu se oceni shranita v izbrano bazo. Za preizkus z začasnimi podatki v korenu projekta zaženi `bash tests/database.sh --all`.

## Kako deluje po vzorcu MVC z vaj

1. **Prikaz.** [CoffeeDB](../web/model/CoffeeDB.php) poveže aktivne kave z ocenami prek `LEFT JOIN`, da na seznamu ostanejo tudi kave brez glasov. SQL z `AVG(r.score)` izračuna povprečje in s `COUNT(r.score)` prešteje glasove. Kadar ni ocen, je povprečje `NULL` in število 0. Seznam poveže samo prvo sliko, podrobnosti pridobijo vse slike ločeno. Dodatne slike zato ne pomnožijo glasov.
2. **Obrazec.** [Podrobnosti](../web/view/shop/detail.php) vsebujejo pet izbirnih gumbov z istim imenom `score`. CSS jih prikaže kot zvezdice. Izbira se shrani šele ob oddaji obrazca. [Povzetek](../web/view/shop/rating-summary.php) je skupen katalogu in podrobnostim. Povprečje zaokrožimo na eno decimalno mesto samo pri izpisu.
3. **Preverjanje.** [index.php](../web/public/index.php) prek HTTPS prebere prijavljeno stranko iz seje. [CoffeeController](../web/controller/shop/CoffeeController.php) poišče aktivno kavo po oznaki v naslovu. Pri POST preveri prijavo, žeton CSRF in izbrano vrednost. Manjkajoča prijava ali napačen žeton vrne HTTP 403, napačna ocena 422 in neobstoječa ali umaknjena kava 404.
4. **Shranjevanje.** [RatingDB](../web/model/RatingDB.php) s pripravljeno poizvedbo PDO uporabi ID stranke iz seje in ID izbrane kave iz baze. [Tabela ratings](../database/schema.sql) že ima sestavljeni primarni ključ `(customer_id, coffee_id)`. Prva ocena ustvari vrstico, `ON DUPLICATE KEY UPDATE` pri ponovni oddaji spremeni samo vrednost `score`. Dodatni uvoz baze ni potreben.
5. **Po oddaji.** Strežnik z odgovorom HTTP 303 preusmeri brskalnik nazaj na isto kavo. Brskalnik pošlje GET, zato osvežitev strani ne ponovi oddaje.

## Samodejni preizkusi

[Preizkusi modela](../tests/ratings.php) preverijo dve stranki, ponovni glas, več slik, deaktivacijo računa in umik kave. Funkcija `ratings()` v [spletnih preizkusih](../tests/https.py) preveri še obrazec, ločitev sej, napačne vnose, ohranitev filtrov in javni prikaz. Preizkusi osebja posebej preverijo, da administrator in prodajalec ne moreta oddati ocene.
