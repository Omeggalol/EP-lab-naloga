# 02 · Katalog kav

Oseba A na veji `feature/catalog` poskrbi, da obiskovalec brez prijave poišče kavo, primerja cene in odpre podrobnosti. Podatki prihajajo iz [baze Zrno](01-podatkovni-model.md).

## Povezava z vajami

V arhivu [mvc (1).zip](../vaje/mvc%20%281%29.zip) poišči primer s knjigami. Pri branju začni z obiskom kataloga brez filtrov. Takrat je pot skozi program najkrajša.

| Primer s knjigami | Trgovina Zrno | Naloga |
| --- | --- | --- |
| `index.php` | [index.php](../web/public/index.php) | V polju `$urls` poišče funkcijo za izbrano pot. |
| `BooksController::index()` | [CoffeeController::index()](../web/controller/shop/CoffeeController.php) | Prebere vhod s `filter_input_array` in izbere seznam ali podrobnosti. |
| `BookDB::getAll()` | [CoffeeDB::getAll()](../web/model/CoffeeDB.php) | Sestavi SQL za seznam. Privzete vrednosti omogočajo klic brez argumentov. |
| `AbstractDB::query()` | [AbstractDB::query()](../web/model/AbstractDB.php) | Pridobi povezavo iz [DB.php](../web/model/DB.php) in pokliče `prepare()`, `execute()` ter `fetchAll()`. |
| `ViewHelper::render()` | [ViewHelper::render()](../web/ViewHelper.php) | Podatke krmilnika poda pogledu in vrne nastali HTML. |
| `book-list.php`, `book-detail.php` | [list.php](../web/view/shop/list.php), [detail.php](../web/view/shop/detail.php) | Izpišeta podatke. Oba vključita skupno glavo in nogo. |

Krmilnik bi brez iskanja za seznam potreboval samo ta klic.

```php
echo ViewHelper::render('view/shop/list.php', [
    'coffees' => CoffeeDB::getAll(),
    'filters' => [],
    'query' => '',
    'roast' => '',
    'sort' => 'default'
]);
```

Kako se v pogledu pojavi `$coffees`? V krmilniku je `coffees` ključ polja. Funkcija `extract()` v `render()` iz tega ključa ustvari lokalno spremenljivko. Pogled gre s `foreach` skozi vrstice in za vsako sestavi povezavo do kave. Funkcija `escape()` v [glavi](../web/view/shop/header.php) pri izpisu besedila uporabi `htmlspecialchars()`.

Na vajah so knjigo poiskali po številskem ID. Pri kavi že imamo enolično oznako `slug`, zato jo uporabljamo v naslovu. Za zdaj je v `AbstractDB` samo del za branje podatkov. Parametre pripravimo neposredno v modelu in jih predamo PDO.

## Preizkus v brskalniku

1. Odpri [lokalni katalog v Apacheju](http://localhost/netbeans/EP-lab-naloga/web/public/). Svež uvoz vsebuje 30 kav. Če so v bazi ostale še štiri prejšnje aktivne kave, jih bo na strani 34.
2. Vpiši `lavazza -forte` in klikni **Išči**. Med vzorčnimi kavami dobiš sedem zadetkov. Minus pred besedo izloči vse zadetke, ki vsebujejo »forte«.
3. Izberi **Temno** in **Najvišja cena** ter klikni **Išči**. Ostati morata dve kavi, prva za 26,40 € in druga za 20,50 €.
4. Odpri prvo kavo in klikni **Nazaj na kave**. Iskanje, stopnja praženja in vrstni red se ohranijo, ker jih povezava vsebuje v naslovu URL.
5. Poskusi še `zzzzzz`. Prazen seznam je veljaven rezultat iskanja. Če odpreš `?coffee=neobstojeca-kava`, strežnik vrne HTTP 404, ker si zahteval točno določen izdelek.

## Kako pride iskanje do MySQL

Pri tretjem koraku brskalnik pošlje zahtevo GET s parametri `?q=lavazza+-forte&roast=temno&sort=high`. Znak `+` v tem zapisu predstavlja presledek. PHP prebere iskalni niz kot `lavazza -forte`.

Krmilnik preveri dolžino iskanja in dovoljene vrednosti filtrov. Neveljavni pogoji vrnejo HTTP 400. Model sestavi poizvedbo samo za aktivne kave. Za primer iz tretjega koraka so pomembni trije pogoji.

| Pogoj | Vrednost, ki jo PDO veže na parameter |
| --- | --- |
| `c.roast = :roast` | `temno` |
| `LIKE :term0` | `%lavazza%` |
| `NOT LIKE :term1` | `%forte%` |

Model združi ime, poreklo, praženje in opis z `CONCAT_WS`. Vsi pogoji morajo veljati hkrati. Odstotka na robovih pomenita, da je izraz lahko kjer koli v besedilu. Če obiskovalec sam vpiše `%` ali `_`, ju model obravnava dobesedno. Za vrstni red izbere enega od vnaprej zapisanih izrazov SQL.

Obrazec GET deluje samostojno. Za preizkus izklopi JavaScript v brskalniku, osveži stran in klikni **Išči**. Brskalnik naloži celotno stran. Ko je [JavaScript](../web/public/assets/js/shop.js) vklopljen, 300 ms po zadnji spremembi s `fetch()` pošlje isti obrazec in osveži samo rezultate. To je dodatna funkcionalnost AJAX.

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

Za [nadomestno sliko kav brez fotografije](../web/public/assets/images/espresso.webp) je bilo uporabljeno vgrajeno orodje ImageGen. Sliko smo za splet pretvorili v WebP. Izvirno navodilo za izdelavo slike je shranjeno spodaj.

```text
Photorealistic art-directed campaign photo for a specialty coffee shop. Ultra-wide panoramic horizontal composition 3:1. Beautiful top-down flatlay on a very dark forest pine green subtly textured matte surface. On the right half only, centered at x=72%, y=50%, a tactile speckled ivory ceramic espresso cup seen directly overhead filled with rich fresh espresso and swirling golden-brown tiger crema, small handle toward lower right on a matching round saucer. Cup diameter 36% image height, saucer diameter 72% image height. A scattering of glossy medium roasted brown coffee beans across right, a cropped branch with fresh rich green textured coffee leaves and a few small red coffee cherries enters from upper right edge. Warm raking natural morning light on cup and beans, stunning soft dimensional shadows on dark green surface. Spacious modern premium European coffee brand editorial still life, tactile detail. Left half entirely empty dark forest green tabletop negative space with soft organic shadows. No text, graphics, logos, packaging, coasters, cutlery, hands or people.
```
