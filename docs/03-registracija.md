# 03 · Registracija stranke

Gumb **Ustvari račun** pošlje podatke strežniku. Če so veljavni, je [CAPTCHA](14-captcha.md) pravilno rešena in je e-poštni naslov prost, se v [bazo](../database/schema.sql) shranita račun in naslov stranke. Po registraciji se prikaže potrditev s povezavo na [prijavo](04-prijava.md).

## Kako preizkusiš obrazec

1. V [katalogu](http://localhost/netbeans/EP-lab-naloga/web/public/) zgoraj desno klikni **Registracija**. Brskalnik preide na [obrazec prek HTTPS](https://localhost/netbeans/EP-lab-naloga/web/public/index.php/register).
2. Za preizkus uporabi izmišljene podatke. V hišno številko vpiši `12a`. Polje je tipa `text`, ker je del hišne številke lahko tudi črka.
3. Izberi **1000 Ljubljana**. Na seznamu je prikazan tudi kraj. Vrednost izbrane možnosti je samo `1000`, ker je to ključ v tabeli `postal_codes`.
4. Vpiši še prost e-poštni naslov, na primer `ana@example.test`. V prvo polje za geslo vpiši `Test-kava-365`, v ponovitev pa `Test-kava-987`. Prepiši pet številk s slike in klikni **Ustvari račun**.
5. Pod poljem za ponovitev se pojavi »Gesli se ne ujemata.« Ime, priimek, naslov, izbrana pošta in e-pošta ostanejo v obrazcu. Obe polji za geslo sta prazni.
6. V obe polji vpiši isto testno geslo, prepiši številke z nove slike in znova klikni **Ustvari račun**. Ob uspehu se prikaže »Registracija je uspela«. S tem korakom ustvariš trajen zapis v svoji lokalni bazi.
7. Vrni se v katalog, odpri nov obrazec in ponovi registracijo z istim e-poštnim naslovom. Ob polju za e-pošto se izpiše »Ta e-poštni naslov je že v uporabi.« Prvotni račun in naslov ostaneta nespremenjena.

Če brskalnik ne zaupa potrdilu za `localhost`, pred uporabo pravih podatkov z osebo B preveri izdajatelja strežniškega potrdila. Za drug naslov strežnika, na primer `zrno.local`, je treba pri Apacheju nastaviti okoljsko spremenljivko `ZRNO_HTTPS_HOST` na ustrezno ime gostitelja. Pri lokalni namestitvi je privzeta vrednost `localhost`.

## Kako PHP pripravi stran

V [index.php](../web/public/index.php) je pot `register` v polju `$urls`. Zahtevo GET prek HTTP preusmeri na HTTPS. Nato [CustomerController::registerForm()](../web/controller/shop/CustomerController.php) izvede isti vzorec kot `BooksController::addForm()` na vajah. Pri prvem prikazu sta polji `$values` in `$errors` prazni.

```php
echo ViewHelper::render('view/shop/register.php', [
    'token' => $_SESSION['registration_token'],
    'captcha' => Captcha::issue(),
    'postalCodes' => PostalCodeDB::getAll(),
    'values' => $values,
    'errors' => $errors
]);
```

[PostalCodeDB::getAll()](../web/model/PostalCodeDB.php) prek `AbstractDB::query()` pridobi pošte, urejene po poštni številki. [ViewHelper](../web/ViewHelper.php) iz ključa `postalCodes` pripravi spremenljivko `$postalCodes`. V [customer-fields.php](../web/view/shop/customer-fields.php) zanka `foreach` za vsako vrstico izpiše en `<option>`. Ta del obrazca uporabljata [registracija](../web/view/shop/register.php) in [urejanje profila](05-profil.md). Funkcija `escape()` poskrbi, da se posebni znaki v imenu kraja izpišejo kot besedilo.

Vsak `<label>` poveže opis z vnosnim poljem. Atribut `name` določi ključ, pod katerim PHP dobi podatek. Atributi `required`, `type="email"` in `minlength` omogočajo osnovno preverjanje v brskalniku. Ker lahko odjemalec pošlje zahtevo tudi mimo obrazca, pogoje preveri še strežnik.

## Tretji korak · Kaj se zgodi ob oddaji

GET pridobi obrazec. Po kliku na gumb brskalnik pošlje POST na isti naslov. Prek HTTPS ga `index.php` preda metodi `CustomerController::register()`. POST prek HTTP dobi odgovor 403.

Ob prvem prikazu PHP v sejo shrani naključen žeton CSRF. V obrazcu je njegova kopija v skritem polju `csrf_token`. Pred obdelavo podatkov krmilnik s `hash_equals()` preveri ujemanje žetona s tistim v seji. Če žeton manjka ali pripada drugi seji, vrne HTTP 403. Ta seja poveže prikaz in oddajo obrazca. Uporabnik še ni prijavljen.

1. `filter_input_array(INPUT_POST, $rules)` prebere osem dovoljenih polj. Dodatno poslano polje `role` prezre. `FILTER_DEFAULT` pusti vsebino nespremenjeno, da jo lahko preverimo sami. Manjkajoče vrednosti ali tabele namesto besedila obravnavamo kot prazen vnos.
2. S `trim()` odstranimo odvečne presledke na robovih. Gesli pustimo pri miru, saj je tudi presledek lahko del gesla.
3. `checkValues()` preveri obliko in dolžino imena ter naslova. E-pošto preveri s `FILTER_VALIDATE_EMAIL`, obstoj pošte pa z `PostalCodeDB::get($code)`. S tem zazna tudi ročno poslano poštno številko, ki je na seznamu ni.
4. Za to vajo sva izbrala najmanj 8 znakov in največ 72 bajtov za geslo. Šumniki v UTF-8 zasedejo več bajtov. Geslo ne sme biti sestavljeno samo iz presledkov. Obe gesli se morata natančno ujemati.
5. Krmilnik preveri še `captcha_id` in `captcha`. Vsaka napaka dobi ključ ustreznega polja. Pri različnih geslih denimo nastane `$errors['password_confirmation']`. Krmilnik vrne HTTP 422 in obrazec prikaže vse napake hkrati. Če je `$errors` prazen, krmilnik pokliče `CustomerDB::insert($data)`.
6. Pred ponovnim izrisom krmilnik iz podatkov za pogled odstrani obe gesli z `unset()`. Preostale vrednosti se izpišejo prek `escape()`. Besedilo z apostrofom, na primer `O'Novak`, tako ostane del vrednosti polja.

V Firefoxu odpri razvijalska orodja s **F12** in zavihek **Omrežje**. Pri različnih geslih vidiš POST z odgovorom 422. Ob uspehu vidiš POST z odgovorom 303 in nato GET z odgovorom 200. Če brskalnik ustavi oddajo zaradi praznega obveznega polja, zahteve v zavihku ne bo.

## Četrti korak · Shranjevanje računa

V [CustomerDB.php](../web/model/CustomerDB.php) je postopek podoben metodi `BookDB::insert()` iz vaj. Knjiga je potrebovala en vnos. Stranka potrebuje dva povezana vnosa.

Recimo, da se Ana Novak registrira z naslovom Šolska ulica 12a, 1000 Ljubljana. Za prijavo bo uporabljala e-poštni naslov.

| Tabela | Kaj se zgodi ob registraciji |
| --- | --- |
| `users` | Vstavimo ime, priimek, enolični e-poštni naslov in rezultat `password_hash($password, PASSWORD_DEFAULT)`. Strežnik določi vlogo `customer`. Recimo, da MySQL dodeli ID 17. |
| `customers` | Vstavimo `user_id = 17`, ulico, hišno številko `12a` in poštno številko `1000`. |
| `postal_codes` | Preberemo obstoječi par `1000 Ljubljana`. Isti kraj lahko uporablja več strank. |

Polje `customers.user_id` je primarni in tuji ključ. Poveže naslov s pravim računom in za en račun dovoli največ en zapis stranke. ID 17 je samo primer. Pravi ID dobimo z `lastInsertId()` na isti povezavi PDO takoj po prvem vnosu.

### Zakaj transakcija

1. PHP z `password_hash()` pripravi zgoščeno geslo. Ponovitev gesla se uporablja samo pri preverjanju. Obe vnosni polji ostaneta zunaj poizvedb SQL.
2. `beginTransaction()` začne transakcijo. [AbstractDB::modify()](../web/model/AbstractDB.php) s pripravljenim stavkom PDO vstavi račun in vrne njegov ID.
3. Drugi klic `modify()` uporabi ta ID za naslov. Ko uspeta oba vnosa, `commit()` potrdi spremembe.
4. Če se med vnosoma zgodi napaka, `rollBack()` razveljavi transakcijo. Če bi na primer po odobritvi obrazca iz tabele pošt izginila izbrana pošta, bi tuji ključ preprečil shranjevanje naslova. Razveljavi se tudi že izvedeni vnos v `users`.

### Kaj se zgodi pri podvojeni e-pošti

Stolpec `users.email` ima omejitev `UNIQUE`. Če poskušata dva obiskovalca hkrati ustvariti račun z istim naslovom, MySQL enega od vnosov zavrne s kodo 1062. Ob tej napaki pri prvem vnosu model po razveljavitvi vrne `null`. Krmilnik doda napako v `$errors['email']`. Enoličnost velja tudi za deaktivirane račune in druge vloge.

### Zakaj preusmeritev

Po uspehu krmilnik odstrani uporabljeni žeton in v seji označi uspešno registracijo. [ViewHelper::redirect()](../web/ViewHelper.php) pošlje HTTP 303. Brskalnik nato s svežo zahtevo GET odpre [potrditev](../web/view/shop/registered.php). Ob osvežitvi strani se oddaja obrazca ne ponovi.

### Preverjanje v Workbenchu

V Workbenchu izberi shemo `zrno`. S prvo poizvedbo preveri možnosti za izbiro pošte. Druga pokaže, kako bi po registraciji prebral podatke stranke.

```sql
SELECT code, city FROM postal_codes ORDER BY code;

SELECT u.id, u.email, c.street, c.house_number, p.code, p.city
FROM users u
JOIN customers c ON c.user_id = u.id
JOIN postal_codes p ON p.code = c.postal_code
WHERE u.role = 'customer' AND u.email = 'ana@example.test';
```

Če testnega računa še ni, je drugi rezultat prazen.

## Primerjava z dodajanjem knjige

Primer je v [mvc (1).zip](../vaje/mvc%20%281%29.zip).

| Na vajah | Pri Zrnu |
| --- | --- |
| `BooksController::addForm()` | `CustomerController::registerForm()` pridobi seznam pošt in z `ViewHelper::render()` prikaže obrazec. |
| `view/book-add.php` | `view/shop/register.php` prikaže osebne podatke, naslov, geslo in ponovitev gesla. |
| `BooksController::add()` | `CustomerController::register()` s `filter_input_array(INPUT_POST, ...)` prebere in preveri podatke. Ob napaki ponovno prikaže obrazec s praznima poljema za gesli. |
| `BookDB::insert()` | `CustomerDB::insert()` uporabi eno transakcijo za oba vnosa. Krmilnik po uspehu preusmeri na potrditev. |

V `AbstractDB` sta zdaj skupni metodi `query()` za branje in `modify()` za spreminjanje podatkov. Izpustili smo obvezni deklaraciji `get()` in `getAll()`, ker vsak model potrebuje svoje poizvedbe. Katalog in pošte uporabljajo obe metodi za branje. Pri računu stranke potrebujemo `get()` za prijavljeno stranko in `getByEmail()` za prijavo.

## Samodejni testi

V korenu projekta zaženi `bash tests/database.sh`. [Test registracije](../tests/register.php) uporablja ločeno bazo. Preveri prikaz pošt, žeton obrazca, neveljavne podatke, povezavo računa z naslovom, vlogo stranke in podvojeno e-pošto. S `password_verify()` preskusi pravo in napačno geslo. Nazadnje namenoma pokliče model z neobstoječo pošto in preveri, da po neuspelem drugem vnosu v bazi ni dodatnega uporabnika.
