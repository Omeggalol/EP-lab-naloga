# Prijava administratorja z osebnim potrdilom

## Skupna prijava osebja

V katalogu izberi **Prijava**. Na [strani za prijavo](https://zrno.local/index.php/login) klikni **Prijava s potrdilom**. [Skupna vstopna stran](https://zrno.local/index.php/staff) preveri osebno potrdilo in prebere vlogo iz baze. Administratorja preusmeri na `/index.php/admin`, prodajalca na `/index.php/seller`. Ciljna stran še enkrat preveri dovoljenja.

Potrdilo izbereš pri vzpostavitvi povezave HTTPS. Če Firefox že uporablja izbrano potrdilo, klik ne bo ponovno odprl izbire. Za sočasni preizkus dveh vlog uporabi ločena profila brskalnika.

## Preizkus na že nastavljenem zrno.local

Če HTTPS še ne deluje, najprej sledi [navodilom za namestitev](../README.md#apache-za-zrnolocal). Če imaš že delujoč HTTPS iz veje `feature/apache`, v korenu projekta posodobi samo javno potrdilo CA in nastavitev spletnega mesta HTTPS. Ukazi nadomestijo `zrno-ssl.conf` s projektno predlogo in ohranijo strežniški ključ.

```sh
sudo install -m 0644 infra/apache/zrno-ca.crt /etc/apache2/ssl/zrno-ca.crt
sed "s|/var/www/zrno/web/public|$PWD/web/public|g" infra/apache/default-ssl.conf |
  sudo tee /etc/apache2/sites-available/zrno-ssl.conf >/dev/null
sudo apache2ctl configtest && sudo systemctl reload apache2
```

1. Samo pri prvi pripravi baze brez administratorja izvedi `php database/create-admin.php`. Skripta v eni transakciji ustvari testni račun in povezavo s potrdilom. Naključno geslo zavrže. Če račun že obstaja, ga pusti pri miru.
2. V Firefoxu odpri **Settings → Privacy & Security → View Certificates → Your Certificates → Import**. Uvozi `zrno-admin.pfx` z zasebnim ključem. Samo javna datoteka CRT za prijavo ne zadošča.
3. Odpri [administracijo](https://zrno.local/index.php/admin) in izberi **Zrno Administrator**. Na strani moraš videti `admin@example.test`. Če si že prej obiskal katalog, lahko Firefox ponovno uporabi isto povezavo. Zapri Firefox, ga znova odpri in najprej obišči administracijo. Shranjeno izbiro lahko odstraniš v **View Certificates → Authentication Decisions**.

Za vsak poskus lahko odpreš tudi ločeno povezavo iz terminala. Ukaze izvedi iz korena projekta. Pri PFX vnesi geslo za uvoz, ko ga curl zahteva.

```sh
url=https://zrno.local/index.php/admin
curl --cacert infra/apache/zrno-ca.crt -i "$url"
curl --cacert infra/apache/zrno-ca.crt --cert-type P12 --cert infra/apache/certs/zrno-admin.pfx -i "$url"
curl --cacert infra/apache/zrno-ca.crt --cert-type P12 --cert infra/apache/certs/zrno-uporabnik1.pfx -i "$url"
```

Pričakovani odgovori so po vrsti **403**, **200**, **403**. Če že vzpostavitev TLS spodleti, najprej preveri zaupanje CA, veljavnost potrdil in ime strežnika. Če tudi administrator prejme 403, preveri izbiro osebnega potrdila in ali je Apache naložil novo nastavitev. V Workbenchu lahko preveriš še povezavo v bazi.

```sql
SELECT u.email, u.role, u.active, HEX(c.fingerprint_sha256) AS odtis, c.revoked_at
FROM users u JOIN certificates c ON c.user_id = u.id
WHERE u.role = 'admin';
```

Primerjaj odtis z izpisom `openssl x509 -in infra/apache/certs/zrno-admin.crt -noout -fingerprint -sha256` brez dvopičij. Pričakuješ eno vrstico z `active = 1` in `revoked_at = NULL`.

## Kako zahteva pride do strani

1. **Apache** ob vzpostavitvi HTTPS preveri predloženo osebno potrdilo s pomočjo CA Zrno. Brskalnik pri tem dokaže, da ima pripadajoči zasebni ključ. Ker si katalog in osebje delita naslov, [nastavitev](../infra/apache/default-ssl.conf) uporablja `SSLVerifyClient optional`. Brskalnik lahko že pri obisku kataloga ponudi izbiro potrdila. Obiskovalec jo lahko preskoči in še vedno nakupuje.
2. **Usmerjevalnik** v [index.php](../web/public/index.php) za pot `admin` dovoli GET in HEAD ter HTTP preusmeri na HTTPS. To stori pred obdelavo seje kupca.
3. **Krmilnik** [StaffController](../web/controller/staff/StaffController.php) zahteva Apachejev rezultat `SSL_CLIENT_VERIFY = SUCCESS`. Iz `SSL_CLIENT_CERT` s funkcijo [openssl_x509_fingerprint](https://www.php.net/manual/en/function.openssl-x509-fingerprint.php) izračuna SHA-256. Argument `true` vrne 32 bajtov za stolpec `BINARY(32)`. Podatka posreduje [mod_ssl](https://httpd.apache.org/docs/2.4/mod/mod_ssl.html#ssloptions) prek `StdEnvVars` in `ExportCertData`.
4. **Model** [CertificateDB](../web/model/CertificateDB.php) po odtisu poišče nepreklicano potrdilo in prek `user_id` preveri, ali je račun aktiven in ima vlogo `admin`. Tako tudi veljavno potrdilo uporabnika Uporabnik1 samo po sebi ne odpre administracije.
5. **Pogled** [admin.php](../web/view/staff/admin.php) prikaže ime in e-pošto ali splošno zavrnitev. Ob naslednji zahtevi se preverjanje ponovi. Odjava iz trgovine ne izbriše izbire potrdila v brskalniku.

Preizkusi z `bash tests/database.sh --all` uporabijo začasno CA, osebno potrdilo, Apache in MySQL. Zajemajo tudi spremembo vloge, deaktivacijo in preklic.

## Prijava prodajalca

[Prodajalec](https://zrno.local/index.php/seller) uporablja enako preverjanje, le da krmilnik zahteva vlogo `seller`. Račun mora biti aktiven in povezan z njegovim osebnim potrdilom. Administrator s svojim potrdilom nima dostopa do te strani. Enako velja v obratni smeri.
