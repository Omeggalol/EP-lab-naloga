# 19 · Slike kav (uporabniški vmesnik V2, 7 %)

## Preizkus

1. Prijavi se kot prodajalec. Odpri **Kave → Dodaj kavo**, vpiši podatke in pod **Dodaj slike** izberi dve datoteki. Za preizkus lahko uporabiš dve različni fotografiji iz mape `web/public/assets/images/coffees`.
2. Shrani kavo. Katalog mora prikazati prvo sliko, podrobnosti kave pa obe.
3. V prodajalčevem seznamu klikni **Uredi**. Pri **Zamenjaj sliko 1** izberi drugo datoteko. Pod **Dodaj slike** lahko hkrati dodaš še tretjo. Po shranjevanju preveri, da je naslovna slika nova, druga nespremenjena in tretja na koncu.

## Kako deluje

- [Obrazec za kavo](../web/view/staff/coffee-fields.php) pošlje podatke in datoteke v eni zahtevi POST z `multipart/form-data`. Polje `images[]` omogoča več datotek. Pri zamenjavi `replace[42]` pomeni sliko z ID-jem 42.
- [SellerController](../web/controller/staff/SellerController.php) preveri žeton obrazca in podatke kave. [CoffeeImages](../web/service/CoffeeImages.php) preveri prenos, velikost in vsebino slike. Dovoljene so slike JPEG, PNG in WebP do 2 MB na datoteko. Celotna zahteva mora ostati znotraj nastavitve PHP `post_max_size`.
- [SellerDB](../web/model/SellerDB.php) shrani kavo in vrstice tabele `images` v isti transakciji. Novi sliki določi naslednji položaj. Pri zamenjavi preveri pripadnost kavi in posodobi pot obstoječe vrstice. Če shranjevanje ne uspe, razveljavi spremembe in počisti nove datoteke.
- Slike dobijo naključna imena v `web/public/uploads`. Baza vsebuje relativne poti. Vzorčne fotografije v `assets/images` ostanejo nedotaknjene. Git naloženih datotek ne prenaša, zato pri selitvi baze prenesi tudi mapo `uploads`.

Za obstoječo namestitev preveri [pravice mape za Apache](../README.md#prodajalec). Samodejni preizkus `bash tests/database.sh --all` v ločenem okolju preveri tudi napačne datoteke, zamenjavo slike druge kave ter prikaz v katalogu in API-ju.
