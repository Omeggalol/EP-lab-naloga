# 12 · Košarica in nakup prek API-ja (A4 in A5)

**A4** pokriva urejanje košarice in zaključek nakupa. **A5** pomeni, da stranka ob osvežitvi na spletu in telefonu vidi iste postavke. Strežniški del je na veji `feature/shop-api`. Oseba B v Androidu poveže zaslon košarice in dialog za potrditev z [zahtevami API-ja](API.md#nakup-in-skupna-košarica-a4-in-a5).

## Preizkus z dvema sejama

Uporabi testno stranko s prazno košarico. V brskalniku se prijavi v trgovino. Nato v terminalu izpelji prvi sklop iz [navodil za prijavo](10-api-prijava.md) z istim računom na istem strežniku. Za konec shrani `logoutToken`. Terminal v tem primeru igra vlogo telefona.

### 1. Iz terminala v spletno trgovino

V istem terminalu zaženi spodnji ukaz. V odgovoru poišči `cartToken`.

```bash
curl --cacert "$ca" --cookie "$piskotki" "$api/cart"
```

Izberi ID aktivne kave iz kataloga. Primer uporabi ID 1. Ko se pojavi poziv, prilepi celoten žeton brez narekovajev.

```bash
read -rs -p 'Prilepi cartToken in pritisni Enter ' zeton
printf '\n'
printf '{"cartToken":"%s","quantity":2}' "$zeton" | \
  curl --cacert "$ca" --cookie "$piskotki" --request PUT --json @- "$api/cart/items/1"
unset zeton
```

V brskalniku odpri **Košarico** in preveri, da sta v njej dva kosa izbrane kave.

### 2. Iz spletne trgovine v terminal

V brskalniku spremeni količino na 3 in klikni **Posodobi**. Ponovi prvi GET v terminalu. Pri isti kavi mora biti `"quantity":3`. Za prikaz predračuna izvedi naslednjo zahtevo.

```bash
curl --cacert "$ca" --cookie "$piskotki" "$api/checkout"
```

Preveri naslov, količine in zneske. Do te točke naročilo še ni oddano.

### 3. Potrditev

**Naslednji ukaz odda pravo naročilo v izbrani bazi.** Za preizkus vnesi `checkoutToken` iz predračuna testne stranke.

```bash
read -rs -p 'Prilepi checkoutToken in pritisni Enter ' zeton
printf '\n'
printf '{"checkoutToken":"%s"}' "$zeton" | \
  curl --cacert "$ca" --cookie "$piskotki" --json @- "$api/orders"
unset zeton
```

Ob uspehu dobiš številko naročila, stanje `pending` in skupni znesek. Osveži spletno košarico, ki je zdaj prazna. Pod **Moja naročila** poišči isto številko. Pred [odjavo v terminalu](10-api-prijava.md) lahko preveriš še [zgodovino naročil prek API-ja](13-api-narocila.md).

Za preizkus zastarelega predračuna pred potrditvijo v brskalniku še enkrat spremeni količino. Pričakuj HTTP 409 in `checkout_changed`. Stranka mora pregledati nov predračun in se ponovno odločiti za oddajo.

## Kako bi to razložil na zagovoru

- **Seja in baza.** V [primeru z vaj](../vaje/index%20%281%29.php) košarico hrani seja. Pri nas ima vsaka naprava svojo sejo, obe pa vsebujeta isti ID stranke. [CartDB](../web/model/CartDB.php) s tem ID-jem bere vrstice iz `cart_items`. Vsak GET prebere trenutno stanje iz baze.
- **Količine.** Spletni gumb za dodajanje poveča količino za en kos. [CartApiController](../web/controller/api/CartApiController.php) pri PUT pokliče `setQuantity()`, ki nastavi izbrano količino. Primarni ključ `(customer_id, coffee_id)` zagotovi eno vrstico za posamezno kavo v košarici stranke.
- **Predračun.** [OrderController](../web/controller/shop/OrderController.php) shrani pregledani predračun in njegov žeton v sejo. Ob potrditvi porabi žeton. [OrderDB](../web/model/OrderDB.php) v transakciji preveri naslov, cene in postavke, zapiše naročilo ter izprazni košarico. Sprememba fotografije na nakup ne vpliva.

Za samodejni preizkus zaženi `bash tests/database.sh`. [Preizkusi nakupa prek API-ja](../tests/api-cart.php) uporabljajo ločeno bazo in preverijo tudi spremembe med dvema sejama ter ponovno oddajo istega naročila.
