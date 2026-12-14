# 05 · Urejanje profila stranke

V sedmem koraku na veji `feature/auth` lahko prijavljena stranka popravi ime, priimek, e-pošto, ulico, hišno številko in pošto. Če spremeni e-pošto, se naslednjič prijavi z novim naslovom in istim geslom. Za [spremembo gesla](06-geslo.md) je na profilu ločena povezava.

## Preizkus v brskalniku

1. [Prijavi se](https://localhost/netbeans/EP-lab-naloga/web/public/index.php/login) s testnim računom. Zgoraj ob imenu izberi **Moj profil**.
2. Preveri, ali so polja in izbrana pošta enaki podatkom ob registraciji. Spremeni ime in klikni **Prekliči**. Ob ponovnem obisku bo ime ostalo enako.
3. Vpiši novo ime, izberi drugo pošto in klikni **Shrani spremembe**. Obvestilo potrdi shranjevanje. V glavi strani se takoj spremeni pozdrav.
4. Če imaš še drugi testni račun, poskusi uporabiti njegov e-poštni naslov in hkrati spremeni ulico. Obrazec pokaže napako in ohrani vnos za popravek. Klikni **Prekliči** in ponovno odpri profil. V bazi sta ostala prvotna e-pošta in ulica.
5. Shrani prost e-poštni naslov, se odjavi in se prijavi z novim naslovom. Po odjavi te neposredna povezava do [profila](https://localhost/netbeans/EP-lab-naloga/web/public/index.php/profile) preusmeri na prijavo.

## Primerjava z urejanjem knjige na vajah

V [mvc (1).zip](../vaje/mvc%20%281%29.zip) poišči `BooksController::editForm()` in `BooksController::edit()`. Enako delitev uporablja [CustomerController](../web/controller/shop/CustomerController.php).

| Korak | Pri knjigah | Pri profilu |
| --- | --- | --- |
| Izbira zapisa | ID knjige pride iz zahteve. | `currentCustomer()` iz seje dobi ID prijavljene stranke in preveri, ali je še aktivna. |
| GET | `BookDB::get()` naloži knjigo. | `editForm()` pokliče `CustomerDB::getProfile()` in prikaže [profile.php](../web/view/shop/profile.php). |
| POST | `edit()` preveri polja in pokliče `BookDB::update()`. | `edit()` preveri žeton CSRF, prebere šest dovoljenih polj in jih preveri z `checkProfileValues()`. |
| Uspeh | Preusmeritev na knjigo. | Preusmeritev HTTP 303 na profil in ponovni prikaz shranjenih podatkov. |

**Zakaj obrazec ne vsebuje ID-ja stranke?** Če je v seji ID 17 in obiskovalec doda `?id=42`, bo krmilnik še vedno uporabil 17. Tudi pri oddaji obrazca sta ID in seznam dovoljenih sprememb ločena.

```php
$data = self::readFields();
$errors = self::checkProfileValues($data);
```

Če je polje napak prazno, sledi klic `CustomerDB::update($customer['id'], $data)`. Vloge, stanja računa in gesla ta postopek ne spreminja. [Registracija in profil uporabljata ista vnosna polja](../web/view/shop/customer-fields.php) in enaka pravila za osebne podatke ter naslov.

## Kako posodobimo dve tabeli

[CustomerDB.php](../web/model/CustomerDB.php) poveže `users` in `customers` s pogojem `c.user_id = u.id`. Pri branju uporabi `SELECT`, pri spremembi pa en stavek MySQL `UPDATE ... JOIN`. Obe tabeli uporabljata InnoDB. Če vnos krši enoličnost e-pošte ali povezavo s poštami, se razveljavijo vse spremembe tega stavka. Pri registraciji smo za enak učinek potrebovali transakcijo, saj smo izvedli dva ločena stavka `INSERT`.

Za ogled sprememb izberi shemo `zrno` v Workbenchu. V zadnji vrstici uporabi trenutni e-poštni naslov svojega testnega računa.

```sql
SELECT u.id, u.first_name, u.last_name, u.email,
       c.street, c.house_number, c.postal_code, p.city
FROM users u
JOIN customers c ON c.user_id = u.id
JOIN postal_codes p ON p.code = c.postal_code
WHERE u.email = 'ana@example.test';
```

Iz korena projekta zaženi `bash tests/database.sh`. [Test profila](../tests/profile.php) v ločeni bazi ustvari dve stranki. Preveri prikaz pravih podatkov, uspešno spremembo, ohranitev gesla in zavrnitev zasedene e-pošte ter neveljavne pošte.
