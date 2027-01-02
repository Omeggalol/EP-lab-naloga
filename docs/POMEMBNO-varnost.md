# POMEMBNO ZA ZAGOVOR · Varnost spletne trgovine

> [!IMPORTANT]
> **Navodila zahtevajo HTTPS za prijavljeno stranko in registracijo, preverjanje vnosov, zaščito pred vrivanjem kode SQL in XSS ter ustrezno hrambo gesel.** Žetonov CSRF izrecno ne omenjajo. V Zrnu jih uporabljamo kot dodatno zaščito obrazcev.

## Zakaj prodajalec potrebuje geslo in potrdilo?

[Prvi korak](../web/controller/staff/StaffController.php) na vratih 443 preveri geslo. Do potrditve ima uporabnik dve minuti in še nima dostopa do vmesnika osebja. [Obrazec](../web/view/staff/confirm.php) pošlje na 8443 samo enkratni žeton. Apache preveri potrdilo, PHP pa zahteva, da njegov odtis pripada istemu aktivnemu računu. Če vpišem geslo prodajalca in izberem potrdilo administratorja, prijava spodleti.

[Menjava gesla](15-potrdila.md) zahteva trenutno geslo in žeton CSRF. Seja hrani odtis zgoščenega gesla, zato po menjavi druge seje izgubijo dostop ob naslednji zahtevi. Geslo za uvoz PFX je ločeno od gesla računa.

## Kratek odgovor na zagovoru

**Zakaj potrebujemo žeton CSRF, če je stranka že prijavljena?**

Brskalnik lahko ob zahtevi samodejno pošlje sejni piškotek. Druga stran bi lahko poskusila v imenu prijavljene stranke poslati zahtevo za praznjenje košarice. Zato strežnik poleg piškotka preveri še naključni žeton iz obrazca. Če žeton manjka ali se ne ujema z žetonom v seji, strežnik vrne HTTP 403 in košarica ostane nespremenjena.

Takšno preverjanje pri obrazcih, ki spreminjajo podatke, priporoča tudi [OWASP v smernicah za preprečevanje CSRF](https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html).

## Kaj zahtevajo navodila za del osebe A

Zahteve so v razdelkih *Spletni vmesnik vloge Stranka*, *Spletni vmesnik anonimnega odjemalca* in *Ostale zahteve*. Desni stolpec opisuje, kako smo jih izvedli v Zrnu.

| Zahteva | Primer v kodi |
| --- | --- |
| Zavarovan kanal | [index.php](../web/public/index.php) preusmeri obisk obrazca na HTTPS in zavrne oddajo prek HTTP. Javni katalog je dostopen tudi prek HTTP. |
| Preverjanje vnosov | [CartController.php](../web/controller/shop/CartController.php) preveri ID kave in količino na strežniku. Za količino sprejme celo število od 1 do 65535. |
| Zaščita pred vrivanjem kode SQL | [CartDB.php](../web/model/CartDB.php) uporablja pripravljene poizvedbe PDO. Vrednosti, kot je ID stranke, poda ločeno od besedila SQL. |
| Zaščita pred XSS | [Funkcija `escape()`](../web/view/shop/header.php) s `htmlspecialchars()` poskrbi, da se ime stranke ali kave v HTML izpiše kot besedilo. |
| Ustrezna hramba gesel | [CustomerDB.php](../web/model/CustomerDB.php) shrani rezultat `password_hash()`. [CustomerController.php](../web/controller/shop/CustomerController.php) preveri vneseno geslo s `password_verify()`. |
| Uporaba metod HTTP | GET prikaže košarico. POST doda kavo, spremeni količino, odstrani kavo ali izprazni košarico. |

## Kje v kodi pokažem CSRF

1. **Nastanek žetona.** [CustomerController::currentCustomer()](../web/controller/shop/CustomerController.php) z `bin2hex(random_bytes(32))` ustvari žeton za košarico in ga shrani v `$_SESSION['cart_token']`.
2. **Oddaja obrazca.** [Obrazec za dodajanje kave](../web/view/shop/add-to-cart.php) pošlje kopijo žetona v skritem polju `csrf_token`. Enako naredijo [obrazci v košarici](../web/view/shop/cart.php).
3. **Preverjanje pred spremembo.** [CartController::change()](../web/controller/shop/CartController.php) prebere poslano vrednost in jo s `hash_equals()` primerja z žetonom trenutne seje. Ob napaki konča obdelavo pred zapisom v bazo.

**Čigavo košarico spreminjamo?** To določa ID prijavljene stranke iz seje. Žeton CSRF preverja veljavnost zahteve. Ceno izdelka strežnik prebere iz baze.

## Hiter preizkus na lokalni strani

S testnim računom dodaj kavo. V brskalniku s tipko F12 odpri pregledovalnik HTML in v obrazcu ob gumbu **Posodobi** začasno izbriši vrednost skritega polja `csrf_token`. Spremeni količino in klikni **Posodobi**. V zavihku **Omrežje** preveri odgovor **403**. Po osvežitvi mora ostati prvotna količina.
