# Prijava administratorja z osebnim potrdilom

## Skupna prijava osebja

V katalogu izberi **Prijava**. Običajna stran za prijavo uporablja HTTPS na vratih 443, kjer Apache ne zahteva osebnega potrdila. Pod obrazcem klikni **Prijava s potrdilom**. Zahteva POST se preusmeri na vrata 8443, kjer Firefox ponudi izbiro potrdila. Apache ga preveri, PHP prebere vlogo iz baze in po uspešni prijavi preusmeri uporabnika nazaj na vrata 443.

Firefox lahko ohrani že izbrano potrdilo za povezavo na vratih 8443. Za izbiro drugega potrdila uporabi novo zasebno sejo ali odstrani shranjeno odločitev.

## Profil in odjava

Po prijavi klikni logotip Zrno za vrnitev v katalog. **Profil** odpre podatke prijavljenega uporabnika. **Administracija** oziroma **Prodaja** te vrne v delovni vmesnik. Seja hrani odtis potrdila. Ob vsaki zahtevi aplikacija preveri, ali ta odtis še pripada aktivnemu računu ustrezne vloge, ali je potrdilo preklicano in ali je poteklo.

**Odjava** prekine prijavo v trgovini. Potrdilo ostane v brskalniku. Po odjavi **Prijava** odpre obrazec tudi ob shranjenem potrdilu. Za ponovno prijavo osebja izberi **Prijava s potrdilom**. Neposredna povezava do zaščitene strani brez veljavne seje ne omogoča dostopa. Če želiš izbrati drugo potrdilo, preveri shranjene odločitve v Firefoxu ali zapri vsa zasebna okna in odpri novo.

## Preizkus na že nastavljenem zrno.local

Če HTTPS še ne deluje, najprej sledi [navodilom za namestitev](../README.md#apache-za-zrnolocal). Če imaš že delujoč HTTPS iz veje `feature/apache`, v korenu projekta posodobi samo javno potrdilo CA in nastavitev spletnega mesta HTTPS. Ukazi nadomestijo `zrno-ssl.conf` s projektno predlogo in ohranijo strežniški ključ.

```sh
sudo install -m 0644 infra/apache/zrno-ca.crt /etc/apache2/ssl/zrno-ca.crt
sed "s|/var/www/zrno/web/public|$PWD/web/public|g" infra/apache/default-ssl.conf |
  sudo tee /etc/apache2/sites-available/zrno-ssl.conf >/dev/null
sudo apache2ctl configtest && sudo systemctl reload apache2
```

1. Samo pri prvi pripravi baze brez administratorja izvedi `php database/create-admin.php`. Skripta v eni transakciji ustvari testni račun in povezavo s potrdilom. Naključno geslo zavrže. Če račun že obstaja, ga pusti pri miru.
2. V Firefoxu odpri **Settings → Privacy & Security → View Certificates → Your Certificates → Import**. Uvozi `zrno-admin.pfx` z zasebnim ključem. Za prijavo potrebuješ tudi pripadajoči zasebni ključ.
3. Odpri [prijavo](https://zrno.local/index.php/login), klikni **Prijava s potrdilom** in izberi **Zrno Administrator**. Na strani moraš videti `admin@example.test`. Če želiš izbrati drugo potrdilo, lahko prejšnjo odločitev odstraniš v **View Certificates → Authentication Decisions**.

Sklop samodejnih testov preveri, da pri vzpostavitvi javne povezave HTTPS na vratih 443 Apache ne zahteva osebnega potrdila. Na vratih 8443 ga zahteva. Če prijava ni uspešna, preveri zaupanje CA, veljavnost potrdil in povezavo v bazi.

```sql
SELECT u.email, u.role, u.active, HEX(c.fingerprint_sha256) AS odtis, c.revoked_at
FROM users u JOIN certificates c ON c.user_id = u.id
WHERE u.role = 'admin';
```

Primerjaj odtis z izpisom `openssl x509 -in infra/apache/certs/zrno-admin.crt -noout -fingerprint -sha256` brez dvopičij. Pričakuješ eno vrstico z `active = 1` in `revoked_at = NULL`.

## Kako zahteva pride do strani

1. **Apache** uporablja dva navidezna gostitelja za isto ime `zrno.local`. Na vratih 443 ima `SSLVerifyClient none`. Ločeni gostitelj na vratih 8443 ima `SSLVerifyClient optional` in preveri predloženo potrdilo s pomočjo CA Zrno. Obe povezavi sta šifrirani z HTTPS. Nastavitvi sta v [default-ssl.conf](../infra/apache/default-ssl.conf).
2. **Usmerjevalnik** v [index.php](../web/public/index.php) preveri žeton prijavnega obrazca. Z odgovorom 307 ohrani metodo POST in žeton pri preusmeritvi na vrata 8443.
3. **Krmilnik** [StaffController](../web/controller/staff/StaffController.php) preveri rezultat `SSL_CLIENT_VERIFY = SUCCESS` in iz javnega potrdila izračuna SHA-256. Po preverbi v bazi zamenja ID seje, shrani odtis, vlogo in čas poteka potrdila ter preusmeri na vrata 443.
4. **Model** [CertificateDB](../web/model/CertificateDB.php) ob vsaki naslednji zahtevi poišče odtis iz strežniške seje. S tem preveri aktivnost računa, vlogo in morebitni preklic. V brskalniku ostane zavarovan sejni piškotek.
5. **Odjava** konča sejo. Naslednja prijava osebja se začne s ponovnim klikom na prijavo s potrdilom.

Preizkusi z `bash tests/database.sh --all` uporabijo začasno CA, osebno potrdilo, Apache in MySQL. Zajemajo tudi spremembo vloge, deaktivacijo in preklic.

## Prijava prodajalca

[Prodajalec](https://zrno.local/index.php/seller) uporablja enako preverjanje, le da krmilnik zahteva vlogo `seller`. Račun mora biti aktiven in povezan z njegovim osebnim potrdilom. Administrator s svojim potrdilom nima dostopa do te strani. Enako velja v obratni smeri.
