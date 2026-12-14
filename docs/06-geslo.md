# 06 · Sprememba gesla stranke

V osmem koraku na veji `feature/auth` prijavljena stranka na strani **Moj profil** izbere **Spremeni geslo**. Obrazec za geslo je ločen od [urejanja osebnih podatkov](05-profil.md). Če spreminjaš tudi naslov, pred odhodom na obrazec za geslo najprej shrani spremembe profila.

## Preizkus v brskalniku

1. [Prijavi se](https://localhost/netbeans/EP-lab-naloga/web/public/index.php/login) s testnim računom in odpri **Moj profil → Spremeni geslo**.
2. Vnesi napačno trenutno geslo in dvakrat enako novo geslo. Po kliku na **Shrani novo geslo** se pod prvim poljem prikaže napaka. Vsa tri polja so spet prazna.
3. Vpiši pravilno trenutno geslo in dve različni novi gesli. Obrazec opozori, da se vnosa ne ujemata. S klikom na **Prekliči** se vrneš na profil brez sprememb.
4. Znova odpri [obrazec za geslo](https://localhost/netbeans/EP-lab-naloga/web/public/index.php/profile/password). Vnesi trenutno geslo in dvakrat isto novo geslo. Novo geslo naj bo drugačno od trenutnega. Po uspešnem shranjevanju se na profilu prikaže potrditev. Ostaneš prijavljen.
5. Odjavi se. Poskusi se prijaviti s starim geslom in nato z novim. Uspe samo drugi poskus.

## Kako je koda povezana z vajami

V `vaje/mvc (1).zip` metoda `BooksController::editForm()` prikaže obrazec za knjigo, `edit()` pa preveri in shrani spremembe. Pri geslu uporabimo isto delitev med GET in POST. Gesel v obrazcu nikoli ne izpolnimo vnaprej.

| Korak | Kaj se zgodi |
| --- | --- |
| GET `profile/password` | [index.php](../web/public/index.php) preveri HTTPS in prijavo. [CustomerController::passwordForm()](../web/controller/shop/CustomerController.php) pripravi žeton CSRF in prikaže [password.php](../web/view/shop/password.php). |
| POST `profile/password` | `changePassword()` preveri žeton in prebere tri polja. ID stranke pridobi iz seje. Pri napačnem žetonu vrne HTTP 403. |
| Preverjanje | `updatePassword()` preveri trenutno geslo. Za novo geslo uporabi isti `checkNewPassword()` kot [registracija](03-registracija.md). Pri napaki vrne obrazec s sporočilom in HTTP 422. |
| Zapis | [CustomerDB::updatePassword()](../web/model/CustomerDB.php) spremeni samo `users.password_hash` pri aktivni stranki. |
| Preusmeritev | Krmilnik zamenja ID trenutne seje, odstrani žeton obrazca in vrne HTTP 303 na profil. Potrditev se prikaže samo enkrat. Prijave v drugih brskalnikih ostanejo veljavne. |

## Zakaj uporabimo dve funkciji za gesla

V gradivu `vaje/slides-vaja4-passwords.pdf` sta prikazana dva postopka. Najprej preverimo, ali trenutno geslo ustreza zgoščeni vrednosti iz baze. To je enak postopek kot pri [prijavi](04-prijava.md).

```php
password_verify($password, $hash)
```

Novo geslo mora imeti vsaj 8 znakov in največ 72 bajtov. Samo presledki ne zadoščajo. Presledke na začetku in koncu sicer ohranimo. Ponovitev se mora ujemati do zadnjega znaka.

Za novo geslo model izračuna novo zgoščeno vrednost.

```php
password_hash($newPassword, PASSWORD_DEFAULT)
```

V MySQL shranimo rezultat te funkcije. Trenutno geslo, novo geslo in ponovitev ostanejo zunaj poizvedbe SQL in seje. Obstoječi stolpec `users.password_hash` zadošča, zato sheme v Workbenchu ni treba spreminjati.

**Kaj če dve zahtevi hkrati spreminjata geslo?** Oba postopka lahko prebereta isto začetno zgoščeno vrednost. Zato stavek `UPDATE` v pogoju `WHERE` preveri tudi, ali je v bazi še vedno točno ta vrednost. Če je prva zahteva geslo že spremenila, druga posodobi nič vrstic. To preverimo s `rowCount()`.

## Samodejni preizkus

Iz korena projekta zaženi `bash tests/database.sh`. [Test gesla](../tests/password.php) v ločeni bazi preveri obrazec, napake pri vnosu, shranjevanje, sočasni spremembi, deaktivacijo računa in ponovno prijavo. Preveri tudi, da osebni podatki in geslo druge stranke ostanejo enaki.
