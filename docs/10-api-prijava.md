# 10 · Prijava in odjava prek API-ja

To je strežniški del razširitve **A1**. Oseba A pripravi poti PHP, oseba B ju pokliče z zaslona v Androidu. [Opis zahtev in odgovorov](API.md) vsebuje tudi možne napake.

## Preizkus v terminalu

Na istem strežniku najprej [registriraj testno stranko](03-registracija.md). Spodnji primer uporablja izmišljene podatke iz navodil za registracijo. Vzorčna baza tega računa ne ustvari.

> [!IMPORTANT]
> Naslov prilagodi svojemu strežniku. V `ca` vpiši pot do javnega potrdila CA, ki je izdala njegovo potrdilo. Pri napaki `curl (60)` preveri izdajatelja in ime gostitelja. Pri preizkusu 17. 12. 2026 potrdilo `/etc/apache2/ssl/epca.crt` na računalniku osebe A ni potrdilo strežniškega potrdila za `localhost`. Za Android naj se tudi ime v naslovu ujema s potrdilom, naprava pa mora zaupati izdajatelju.

V Bashu zaženi prvi sklop. Možnost `--json` pošlje podatke z metodo POST in nastavi vrsto vsebine. Možnost `--cookie-jar` shrani sejni piškotek v začasno datoteko.

```bash
api='https://zrno.local/index.php/api'
ca='/pot/do/zrno-ca.crt'
piskotki=$(mktemp)
curl --cacert "$ca" --cookie-jar "$piskotki" \
  --json '{"email":"ana@example.test","password":"Test-kava-365"}' \
  "$api/login"
```

Pričakuj odgovor s polji `id`, `firstName` in `logoutToken`. V istem terminalu zaženi drugi sklop. Ko se pojavi poziv, prilepi vrednost `logoutToken` brez narekovajev in pritisni Enter.

```bash
read -rs -p 'Prilepi logoutToken in pritisni Enter ' zeton
printf '\n'
printf '{"logoutToken":"%s"}' "$zeton" | curl --cacert "$ca" \
  --cookie "$piskotki" --cookie-jar "$piskotki" --json @- "$api/logout"
unset zeton
unlink "$piskotki"
```

Uspešna odjava vrne `{"loggedOut":true}`. Če dobiš `not_logged_in`, preveri piškotek. Pri `invalid_token` preveri, ali žeton pripada trenutni seji.

## Kako bi to razložil na zagovoru

1. Tako kot v [primeru MVC s knjigami](../vaje/mvc%20%281%29.zip) [index.php](../web/public/index.php) iz poti izbere krmilnik. V tem primeru [CustomerApiController](../web/controller/api/CustomerApiController.php) preveri metodo, HTTPS in vsebino zahteve. Prebere JSON in vrne JSON, ki ga Android uporabi za prikaz.
2. [CustomerController::authenticate()](../web/controller/shop/CustomerController.php) uporabi isti postopek kot [spletna prijava](04-prijava.md). [CustomerDB::getByEmail()](../web/model/CustomerDB.php) poišče aktivno stranko. PHP preveri geslo z `password_verify()` in ob uspehu zamenja ID seje.
3. **ID stranke** je ključ v bazi. **Piškotek** vsebuje ID seje, po katerem PHP pri naslednji zahtevi poišče prijavo. **Žeton za odjavo** pripada tej seji. Android mora pri odjavi poslati piškotek in žeton.
4. `endSession()` preveri žeton, odstrani piškotek in uniči sejo. Če je ista stranka prijavljena tudi v drugem brskalniku, njegova ločena seja ostane odprta.

Samodejna preverjanja zaženeš z `bash tests/database.sh`. [Preizkus API-ja](../tests/api-login.php) uporablja ločeno bazo in med klici znova odpira sejo. Z zgornjima zahtevama dodatno preveriš dejanski prenos piškotka prek Apacheja.
