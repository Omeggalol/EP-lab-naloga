# 04 · Prijava, seje in odjava

Peti korak na veji `feature/auth` je prijava obstoječe stranke. Pri [registraciji](03-registracija.md) ustvarimo račun, pri prijavi pa preverimo, ali podatki ustrezajo aktivni stranki. Oba obrazca uporabljata HTTPS.

## Preizkus v brskalniku

### Testni račun kupca

Za ročni preizkus na lokalnem strežniku `zrno.local` je v bazi registriran Janko Primer.

- E-pošta: `example2@test.net`
- Geslo: `12345678`
- [Prijava](https://zrno.local/index.php/login)

Račun je namenjen lokalnemu preizkušanju. Če uporabljata ločeni lokalni bazi, ga na drugi namestitvi ustvarita z enakimi prijavnimi podatki.

### Postopek preizkusa

1. Za preizkus odpri zasebno okno. Če testnega računa še nimaš, ga ustvari na [registraciji](https://localhost/netbeans/EP-lab-naloga/web/public/index.php/register) z izmišljenimi podatki. Če brskalnik ne zaupa lokalnemu potrdilu, z osebo B preveri nastavitve HTTPS.
2. Na potrditvi klikni **Prijavi se**. Do [prijavnega obrazca](https://localhost/netbeans/EP-lab-naloga/web/public/index.php/login) prideš tudi prek povezave **Prijava** na vrhu kataloga.
3. Vpiši e-poštni naslov testne stranke in napačno geslo. Obrazec znova prikaže e-poštni naslov in prazno polje za geslo. Pri neznanem naslovu, napačnem geslu ali deaktiviranem računu dobiš isto sporočilo. Pri pravilnih podatkih osebja sledi še [preverjanje potrdila](15-potrdila.md).
4. Vpiši pravilno geslo. V katalogu se namesto povezav **Prijava** in **Registracija** prikaže pozdrav s tvojim imenom. Odpri podrobnosti kave in osveži stran. Pozdrav ostane.
5. Za primerjavo v navadnem oknu brez obstoječe prijave odpri [katalog prek HTTPS](https://localhost/netbeans/EP-lab-naloga/web/public/). Tam si še vedno obiskovalec. Prek HTTP je katalog vedno anonimen, ker je sejni piškotek omejen na HTTPS.

## Kako pride zahteva do kode

Po zgledu iz `vaje/mvc (1).zip` [index.php](../web/public/index.php) iz poti in metode HTTP izbere dejanje krmilnika. GET prikaže obrazec, POST preveri vnos.

| Datoteka | Naloga |
| --- | --- |
| [login.php](../web/view/shop/login.php) | Obrazec pošlje e-pošto, geslo in skrit žeton CSRF. |
| [CustomerController.php](../web/controller/shop/CustomerController.php) | `loginForm()` pripravi pogled. `login()` preveri žeton in prebere podatke s `filter_input_array()`. Nato pokliče `authenticate()`. |
| [CustomerDB.php](../web/model/CustomerDB.php) | `getByEmail()` prek PDO poišče aktivno stranko po e-pošti. `JOIN` poveže tabeli `users` in `customers`. Pogoj `role = 'customer'` omeji prijavo na stranke. |
| [CoffeeController.php](../web/controller/shop/CoffeeController.php) | Poda podatke o prijavljeni stranki pogledu seznama ali podrobnosti. |
| [header.php](../web/view/shop/header.php) | Izpiše ime s funkcijo `escape()`. Anonimnemu obiskovalcu na seznamu ponudi prijavo in registracijo. |

## Kako preverimo geslo

Pri registraciji je PHP v `users.password_hash` shranil rezultat `password_hash()`. Pri prijavi krmilnik za najdeno stranko uporabi naslednji klic.

```php
password_verify($password, $customer['password_hash'])
```

Prvi argument je poskusno geslo iz obrazca. Drugi je shranjena zgoščena vrednost iz baze. Funkcija vrne `true` ali `false`. Gesla v obrazcu ob napaki ne izpolnimo ponovno.

## Kaj se ohrani med zahtevami

Na začetku zahteve `session_start()` odpre sejo. Sejo potrebujemo že pri prikazu obrazca, ker vsebuje žeton CSRF. Zato sam obstoj seje še ne pomeni, da je uporabnik prijavljen.

Po uspešni prijavi `session_regenerate_id(true)` zamenja identifikator seje. Krmilnik odstrani žetone obrazcev in shrani ID stranke.

```php
$_SESSION['customer_id'] = $customer['id'];
```

**ID seje in ID stranke imata različni nalogi.** Brskalnik v piškotku `ZRNOSESSID` pošilja ID seje. PHP z njim najde podatke na strežniku, kjer je shranjen `customer_id`. To je ključ do zapisa v tabeli `users`. Gesla in njegove zgoščene vrednosti ne shranjujemo v sejo.

Po prijavi strežnik vrne preusmeritev 303 na katalog. Pri naslednjem GET metoda `currentCustomer()` po ID-ju pridobi samo ID in ime še aktivne stranke. Če prodajalec stranko deaktivira, metoda iz seje odstrani `customer_id`. Tako ob naslednji zahtevi katalog spet prikaže obiskovalca.

## Šesti korak · Odjava

Po prijavi zgoraj desno ob imenu vidiš gumb **Odjava**. Deluje tako na seznamu kav kot na podrobnostih, ker obe strani vključita isti [header.php](../web/view/shop/header.php).

1. Klik na gumb pošlje obrazec z metodo POST na `index.php/logout` prek HTTPS. Odjava spremeni stanje seje, zato navaden obisk povezave z GET vrne HTTP 405 in stranko pusti prijavljeno.
2. [CustomerController::logout()](../web/controller/shop/CustomerController.php) preveri skriti žeton CSRF. Manjkajoč ali napačen žeton pomeni odgovor 403. Obstoječa prijava ostane veljavna.
3. `session_regenerate_id(true)` zamenja ID in izbriše staro sejo. V novi anonimni seji ni podatkov o uporabniku ali veljavnih žetonov prijavljenega računa.
4. Anonimna seja označi odjavo, da shranjeno potrdilo ob naslednjem obisku prijave ne obnovi dostopa. Pri API-ju odjavo še vedno opravi `endSession()`.
5. `ViewHelper::redirect(BASE_URL)` vrne HTTP 303. Brskalnik znova odpre katalog z GET. V glavi se prikažeta **Prijava** in **Registracija**.

Odjava konča samo trenutno sejo. Račun in naslov v MySQL ostaneta shranjena. Če si z istim računom prijavljen še v drugem brskalniku, tam prijava ostane veljavna. Skripta `session.js` druge zavihke iste trgovine prek BroadcastChannel obvesti o spremembi prijave. Ti odprejo katalog s trenutnim menijem. Brez JavaScripta je sprememba vidna ob naslednji zahtevi.

## Preverjanje pred zagovorom

V korenu projekta zaženi `bash tests/database.sh`. [Test prijave](../tests/login.php) ustvari testne podatke v ločeni bazi ter preveri pravilen in napačen vnos, prijavo osebja, menjavo ID-ja seje, ponovno odpiranje seje in deaktivacijo stranke. V Firefoxu lahko pod **F12 → Omrežje** ob uspešni prijavi opazuješ POST s kodo 303 in GET na katalog s kodo 200.

Po prijavi odpri podrobnosti ene kave in klikni **Odjava**. V zavihku **Omrežje** poišči POST na `logout` in preusmeritev na katalog. Osveži stran in preveri, da pozdrava z imenom ni več. Nato se znova prijavi z istimi podatki. Samodejni testi dodatno preverijo, da stari ID seje ne obnovi prijave in da žeton stare seje ne more odjaviti nove.
