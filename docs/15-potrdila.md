# Prijava osebja z geslom in osebnim potrdilom

## Skupna prijava osebja

V katalogu izberi **Prijava** in vnesi e-poštni naslov in geslo računa. Stranka se vrne v katalog. Administratorju in prodajalcu brskalnik odpre izbiro osebnega potrdila na vratih 8443. Izberi potrdilo istega računa. Če je JavaScript izključen, klikni **Nadaljuj s potrdilom**. Za potrditev imaš dve minuti.

Firefox lahko ohrani že izbrano potrdilo za povezavo na vratih 8443. Za izbiro drugega potrdila uporabi novo zasebno sejo ali odstrani shranjeno odločitev.

## Profil in odjava

Po prijavi klikni logotip Zrno za vrnitev v katalog. **Profil** odpre podatke prijavljenega uporabnika. **Administracija** oziroma **Prodaja** te vrne v delovni vmesnik. Seja hrani odtis potrdila. Ob vsaki zahtevi aplikacija preveri, ali ta odtis še pripada aktivnemu računu ustrezne vloge, ali je potrdilo preklicano in ali je poteklo. V **Profil → Spremeni geslo** vpiši trenutno geslo in dvakrat novo. Druge seje tega računa izgubijo dostop ob naslednji zahtevi.

**Odjava** konča sejo v trgovini. Potrdilo ostane v brskalniku. Ob naslednji prijavi znova vnesi e-pošto in geslo. Če želiš zamenjati vlogo, preveri shranjene odločitve v Firefoxu ali zapri vsa zasebna okna in odpri novo.

## Preizkus na že nastavljenem zrno.local

Če HTTPS še ne deluje, najprej sledi [navodilom za namestitev](../README.md#apache-za-zrnolocal). Če imaš že delujoč HTTPS iz veje `feature/apache`, v korenu projekta posodobi samo javno potrdilo CA in nastavitev spletnega mesta HTTPS. Ukazi nadomestijo `zrno-ssl.conf` s projektno predlogo in ohranijo strežniški ključ.

```sh
sudo install -m 0644 infra/apache/zrno-ca.crt /etc/apache2/ssl/zrno-ca.crt
sed "s|/var/www/zrno/web/public|$PWD/web/public|g" infra/apache/default-ssl.conf |
  sudo tee /etc/apache2/sites-available/zrno-ssl.conf >/dev/null
sudo apache2ctl configtest && sudo systemctl reload apache2
```

1. Samo pri prvi pripravi baze brez administratorja izvedi `php database/create-admin.php`. Skripta ustvari testni račun s potrdilom in enkrat izpiše začetno geslo. Če si prej uporabljal samo potrdilo, sledi [navodilom za obstoječi račun](../README.md#testni-potrdili-za-osebje).
2. V Firefoxu odpri **Settings → Privacy & Security → View Certificates → Your Certificates → Import**. Uvozi `zrno-admin.pfx` z zasebnim ključem. Za prijavo potrebuješ tudi pripadajoči zasebni ključ.
3. Odpri [prijavo](https://zrno.local/index.php/login), vnesi `admin@example.test` in geslo računa in izberi **Zrno Administrator**. Na strani moraš videti `admin@example.test`. Če želiš izbrati drugo potrdilo, lahko prejšnjo odločitev odstraniš v **View Certificates → Authentication Decisions**.

Sklop samodejnih testov preveri, da pri vzpostavitvi javne povezave HTTPS na vratih 443 Apache ne zahteva osebnega potrdila. Na vratih 8443 Apache zaprosi za potrdilo, PHP pa ga zahteva za prijavo. Če prijava ni uspešna, preveri zaupanje CA, veljavnost potrdil in povezavo v bazi.

```sql
SELECT u.email, u.role, u.active, HEX(c.fingerprint_sha256) AS odtis, c.revoked_at
FROM users u JOIN certificates c ON c.user_id = u.id
WHERE u.role = 'admin';
```

Primerjaj odtis z izpisom `openssl x509 -in infra/apache/certs/zrno-admin.crt -noout -fingerprint -sha256` brez dvopičij. Pričakuješ eno vrstico z `active = 1` in `revoked_at = NULL`.

## Kako zahteva pride do strani

1. **Apache** uporablja dva navidezna gostitelja za isto ime `zrno.local`. Na vratih 443 ima `SSLVerifyClient none`. Ločeni gostitelj na vratih 8443 ima `SSLVerifyClient optional` in preveri predloženo potrdilo s pomočjo CA Zrno. Obe povezavi sta šifrirani z HTTPS. Nastavitvi sta v [default-ssl.conf](../infra/apache/default-ssl.conf).
2. [CustomerController](../web/controller/shop/CustomerController.php) preveri žeton prijavnega obrazca na vratih 443. Če prijava stranke ne uspe, [StaffController::begin](../web/controller/staff/StaffController.php) preveri geslo aktivnega računa osebja. Strežnik v seji shrani ID, vlogo, različico gesla, rok veljavnosti in enkratni žeton. Uporabnik še nima pravic osebja.
3. [Potrditveni obrazec](../web/view/staff/confirm.php) na vrata 8443 pošlje samo enkratni žeton. [Usmerjevalnik](../web/public/index.php) pokliče `StaffController::login()`. Ta porabi žeton in izračuna odtis SHA-256 potrdila, ki ga je Apache preveril (`SSL_CLIENT_VERIFY = SUCCESS`).
4. [CertificateDB](../web/model/CertificateDB.php) poišče aktivni račun z nepreklicanim potrdilom. ID, vloga in različica gesla se morajo ujemati s prvim korakom. Ob uspehu PHP zamenja ID seje, shrani podatke o prijavi in vrne uporabnika na vrata 443. `currentUser()` sproti preverja, ali dostop še velja.
5. [Sprememba gesla](../web/controller/staff/StaffController.php) preveri žeton CSRF, trenutno geslo in oba vnosa novega gesla. [AdminDB](../web/model/AdminDB.php) posodobi zgoščeno geslo samo za prijavljeni račun, če se prejšnji zapis medtem ni spremenil.

Preizkusi z `bash tests/database.sh --all` uporabijo začasno CA, osebno potrdilo, Apache in MySQL. Zajemajo tudi napačno geslo, potrdilo drugega uporabnika, potek in ponovno uporabo žetona, menjavo gesla, spremembo vloge, deaktivacijo in preklic.

## Prijava prodajalca

[Prodajalec](https://zrno.local/index.php/seller) uporablja enako preverjanje, le da krmilnik zahteva vlogo `seller`. Račun mora biti aktiven in povezan z njegovim osebnim potrdilom. Administrator s svojim potrdilom nima dostopa do te strani. Enako velja v obratni smeri.
