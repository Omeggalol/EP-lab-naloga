# 11 · Profil stranke prek API-ja (A2)

Android lahko po prijavi prikaže in uredi isti profil kot spletna trgovina. Oseba A pripravi API, oseba B poveže zaslon v Androidu s [potmi za profil](API.md#profil-stranke-a2).

## Preizkus s curl

Uporabi testni račun. Izvedi prvi sklop ukazov iz [navodil za prijavo](10-api-prijava.md) in shrani vrednost `logoutToken` za konec. V istem terminalu pred odjavo izvedi spodnje korake. Spremenili bodo podatke testne stranke na izbranem strežniku.

### 1. Prikaži profil

```bash
curl --cacert "$ca" --cookie "$piskotki" "$api/profile"
```

Preveri ime, priimek, e-pošto in naslov. Iz `postalCodes` lahko aplikacija sestavi spustni seznam pošt. Strežnik vrne tudi ločena žetona za urejanje profila in spremembo gesla. Gesla in njegove zgoščene vrednosti ne vrne.

### 2. Spremeni samo hišno številko

Ob pozivu prilepi celotno vrednost `profileToken` brez narekovajev.

```bash
read -rs -p 'Prilepi profileToken in pritisni Enter ' zeton
printf '\n'
printf '{"profileToken":"%s","houseNumber":"8b"}' "$zeton" | \
  curl --cacert "$ca" --cookie "$piskotki" --request PATCH --json @- "$api/profile"
unset zeton
```

V odgovoru pričakuj hišno številko `8b`. Preostala polja morajo biti enaka kot prej. Ponovi prvi korak ali se z istim računom prijavi v spletni trgovini in odpri **Moj profil**.

### 3. Spremeni geslo testne stranke

Primer predvideva testno geslo iz navodil za prijavo. Ob pozivu prilepi `passwordToken`. Možnost `--cookie-jar` shrani novi piškotek, da lahko nadaljuješ delo v isti seji.

```bash
read -rs -p 'Prilepi passwordToken in pritisni Enter ' zeton
printf '\n'
printf '{"passwordToken":"%s","currentPassword":"Test-kava-365","newPassword":"Novo-testno-geslo-42","passwordConfirmation":"Novo-testno-geslo-42"}' "$zeton" | \
  curl --cacert "$ca" --cookie "$piskotki" --cookie-jar "$piskotki" \
  --json @- "$api/profile/password"
unset zeton
```

Po odgovoru `{"passwordChanged":true}` ponovi GET. Profil mora biti še vedno dostopen. Nato izvedi [odjavo](10-api-prijava.md) s prvotnim `logoutToken`. Ob naslednji prijavi uporabi novo geslo.

## Kako bi to razložil na zagovoru

- **Izbira računa.** V [primeru MVC z vaj](../vaje/mvc%20%281%29.zip) `BooksController::editForm()` poišče knjigo po ID-ju iz zahteve. Pri profilu [CustomerApiController](../web/controller/api/CustomerApiController.php) uporabi ID aktivne stranke iz seje. Zato dodatek `?id=42` ne odpre tujega profila.
- **Preverjanje sprememb.** PATCH lahko vsebuje eno samo polje. Krmilnik ga združi s trenutnimi podatki in pokliče isti `checkProfileValues()` kot [spletni obrazec](05-profil.md). V bazo pošlje samo spremenjena polja.
- **Zapis.** [CustomerDB::update()](../web/model/CustomerDB.php) z enim stavkom posodobi `users` in `customers`. Če e-pošta v zahtevi manjka, PHP poda `NULL` in `COALESCE(:email, u.email)` ohrani trenutni naslov v bazi. Izrecno poslan `null` krmilnik zavrne.
- **Geslo.** [CustomerController::updatePassword()](../web/controller/shop/CustomerController.php) preveri staro geslo in ponovitev novega. Po uspehu zamenja ID seje in odstrani uporabljeni žeton. Za novo spremembo gesla aplikacija ponovno odpre profil.

Ukaz `bash tests/database.sh` zažene tudi [preizkuse profila](../tests/api-profile.php) v ločeni bazi. Med drugim preverijo, da ob zasedeni e-pošti ostane nespremenjen tudi naslov za dostavo.
