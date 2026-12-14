# 02 · Katalog kav

Oseba A na veji `feature/catalog` poskrbi, da obiskovalec brez prijave poišče kavo, primerja cene in odpre podrobnosti. Podatki prihajajo iz [baze Zrno](01-podatkovni-model.md).

## Preizkus v brskalniku

1. Odpri [lokalni katalog v Apacheju](http://localhost/netbeans/EP-lab-naloga/web/public/). Svež uvoz vsebuje 30 kav. Če so v bazi ostale še štiri prejšnje aktivne kave, jih bo na strani 34.
2. Vpiši `lavazza -forte`. Med vzorčnimi kavami dobiš sedem zadetkov. Minus pred besedo izloči vse zadetke, ki vsebujejo »forte«.
3. Izberi **Temno** in **Najvišja cena**. Ostati morata dve kavi, prva za 26,40 € in druga za 20,50 €.
4. Odpri prvo kavo in klikni **Nazaj na kave**. Iskanje, stopnja praženja in vrstni red se ohranijo, ker jih povezava vsebuje v naslovu URL.
5. Poskusi še `zzzzzz`. Prazen seznam je veljaven rezultat iskanja. Če odpreš `?coffee=neobstojeca-kava`, strežnik vrne HTTP 404, ker si zahteval točno določen izdelek.

## Kako pride iskanje do MySQL

Pri tretjem koraku brskalnik pošlje zahtevo GET s parametri `?q=lavazza+-forte&roast=temno&sort=high`. Znak `+` v tem zapisu predstavlja presledek. PHP prebere iskalni niz kot `lavazza -forte`.

| Del aplikacije | Kaj naredi pri tej zahtevi |
| --- | --- |
| [Vstopna točka](../web/public/index.php) | Izbere metodo `CoffeeController::home()`. |
| [Krmilnik](../web/controller/shop/CoffeeController.php) | Prebere `$_GET`, preveri dolžino iskanja in dovoljene vrednosti filtrov. Neveljavni pogoji vrnejo HTTP 400. |
| [Model](../web/model/CoffeeDB.php) | Metoda `getAll()` izbere aktivne kave s temnim praženjem, zahteva ujemanje z »lavazza«, izloči »forte« in uredi cene padajoče. |
| [Pogled](../web/view/shop/home.php) | Pripravi stran in vključi [seznam](../web/view/shop/list.php) ali [podrobnosti](../web/view/shop/detail.php). Pri izpisu besedila uporabi `htmlspecialchars()`, da se posebni znaki prikažejo kot besedilo. |

Model združi ime, poreklo, praženje in opis z `CONCAT_WS`. Za vsako besedo doda pogoj `LIKE ?` ali `NOT LIKE ?`. Vsi pogoji morajo veljati hkrati. PDO pri izvedbi poizvedbe na mesta vprašajev veže vrednosti, kot sta `%lavazza%` in `%forte%`. Odstotka na robovih pomenita, da je izraz lahko kjer koli v besedilu. Če obiskovalec sam vpiše `%` ali `_`, ju model obravnava dobesedno. Za vrstni red izbere enega od vnaprej zapisanih izrazov SQL.

[JavaScript](../web/public/assets/js/shop.js) po zadnjem vnosu čaka 300 ms, nato s `fetch()` pridobi stran in zamenja samo vsebino `#results`. Če med čakanjem na odgovor nadaljuješ tipkanje, prekliče prejšnjo zahtevo. Brez JavaScripta iskanje še vedno deluje z oddajo obrazca GET.

## Zakaj ima kava lahko več slik in eno kartico

Kava ima enolično oznako `slug`, na primer `illy-classico-espresso-250`. Klik na kartico pošlje `?coffee=illy-classico-espresso-250`. Model v `get()` poišče aktivno kavo s to oznako in nato vse njene slike po vrstnem redu `position`. Neaktivna kava vrne HTTP 404 tudi prek neposredne povezave.

Na seznamu izberemo samo prvo sliko z `ORDER BY position LIMIT 1`. Zunanji stik `LEFT JOIN` ohrani tudi kavo brez fotografije. Zanjo pogled prikaže nadomestno sliko. Nalaganje slik prek vmesnika prodajalca sodi v delo osebe B.

[Skripta za povezovanje slik](../database/seed-images.php) primerja ime datoteke brez končnice z oznako `slug`. Tako na različnih računalnikih lahko ista kava dobi različen številski ID. V tabelo `images` zapiše pot do datoteke, opis, položaj in ID kave. Obstoječe slike preskoči. Če je povezava z bazo že urejena in so vzorčne kave uvožene, v korenu projekta zadostuje en ukaz.

```sh
php database/seed-images.php
```

## Samodejni testi

V korenu projekta zaženi `bash tests/database.sh`. Skripta ustvari začasno ločeno instanco MySQL, uvozi shemo in vzorčne podatke ter dvakrat zažene povezovanje slik. Prvič se doda 30 vrstic, drugič 0. [Testi kataloga](../tests/catalog.php) preverijo še datoteke, iskanje, razvrščanje, več slik pri isti kavi in skrivanje neaktivnih kav. Ob koncu skripta odstrani testno bazo. Podatki v lokalni bazi `zrno` ostanejo nespremenjeni.

## Viri

Imena, mase in fotografije embalaže izvirajo iz ponudbe [Mocafino](https://www.mocafino.si/kava-v-zrnu/). Povezave do posameznih izdelkov so v [seed.sql](../database/seed.sql). Cene, opisi, poreklo in praženje so izmišljeni za vajo. Pred javno objavo preverita dovoljenje za uporabo fotografij. Pisava DM Sans je priložena z [licenco OFL](../web/public/assets/fonts/OFL.txt).

Za [naslovno sliko](../web/public/assets/images/espresso.webp) je bilo uporabljeno vgrajeno orodje ImageGen. Sliko smo za splet pretvorili v WebP. Izvirno navodilo za izdelavo slike je shranjeno spodaj.

```text
Photorealistic art-directed campaign photo for a specialty coffee shop. Ultra-wide panoramic horizontal composition 3:1. Beautiful top-down flatlay on a very dark forest pine green subtly textured matte surface. On the right half only, centered at x=72%, y=50%, a tactile speckled ivory ceramic espresso cup seen directly overhead filled with rich fresh espresso and swirling golden-brown tiger crema, small handle toward lower right on a matching round saucer. Cup diameter 36% image height, saucer diameter 72% image height. A scattering of glossy medium roasted brown coffee beans across right, a cropped branch with fresh rich green textured coffee leaves and a few small red coffee cherries enters from upper right edge. Warm raking natural morning light on cup and beans, stunning soft dimensional shadows on dark green surface. Spacious modern premium European coffee brand editorial still life, tactile detail. Left half entirely empty dark forest green tabletop negative space with soft organic shadows. No text, graphics, logos, packaging, coasters, cutlery, hands or people.
```
