# Zrno | Priprava na samostojni zagovor

**Začni tukaj.** Odpri [trgovino](https://zrno.local/), Android in projekt v VS Code. S `Ctrl+P` poiščeš datoteko, s `Ctrl+G` skočiš na vrstico, s `Ctrl+Shift+F` poiščeš ime metode po projektu. Povezave spodaj vodijo do kode. Če se vrstice po spremembah premaknejo, poišči ime metode.

**Kako vaditi.** Pri vsakem vprašanju najprej odgovori na glas brez branja. Nato pokaži funkcijo v aplikaciji, odpri kodo in povej, kaj bi se zgodilo ob napaki. Oba predelajta vse sklope. **A** naj najprej razloži Apache, potrdila, osebje in Android (6–7). **B** naj najprej razloži MVC, bazo, trgovino in strežniški API (1–5 in 7). Nato zamenjajta vlogi. Pri varnosti in nakupu vsak samostojno pokaže celotno pot zahtevka.

[1. MVC](#mvc) · [2. Baza](#baza) · [3. Katalog](#katalog) · [4. Račun](#racun) · [5. Nakup](#nakup) · [6. Osebje](#osebje) · [7. Android in API](#android) · [8. Varnost](#varnost) · [9. Poskusni zagovor](#vaja)

<a id="mvc"></a>
## 1. Kako je aplikacija sestavljena?

> Zrno je spletna trgovina s kavo. Brskalnik in aplikacija v Kotlinu pošiljata zahtevke istemu strežniku Apache. PHP preveri uporabnika in podatke ter prek PDO dostopa do MySQL. Brskalniku vrne HTML, Androidu pa podatke v obliki JSON. Oba uporabljata iste modele za košarico in naročila.

**Pokaži en klik od začetka do konca.** Kot prijavljena stranka na strani kave klikni »V košarico«.

| Korak | Kaj odpreš | Kaj razložiš |
|---|---|---|
| 1. Obrazec | [add-to-cart.php](../web/view/shop/add-to-cart.php) | Obrazec pošlje POST z dejanjem, ID-jem kave in žetonom. |
| 2. Usmerjanje | [index.php · 213](../web/public/index.php#L213) | Pot `cart` in metoda POST izbereta `CartController::change`. GET odpre pregled. |
| 3. Krmilnik | [CartController.php · 18](../web/controller/shop/CartController.php#L18) | Preveri žeton in podatke, iz prijavljene stranke dobi ID in izbere dejanje. |
| 4. Model | [CartDB.php · 38](../web/model/CartDB.php#L38) | SQL vstavi postavko ali poveča količino. Tu pokaži `ON DUPLICATE KEY UPDATE`. |
| 5. Odgovor | [ViewHelper.php · 22](../web/ViewHelper.php#L22) | Po uspehu preusmeritev 303 sproži GET. Osvežitev strani zato ne ponovi dodajanja. |
| 6. Pogled | [CartController.php · 8](../web/controller/shop/CartController.php#L8) → [cart.php](../web/view/shop/cart.php) | Krmilnik prebere povzetek, pogled izpiše artikle in skupno ceno. |

To je **MVC**. Model dela s podatki, krmilnik obravnava zahtevo, pogled sestavi prikaz. [ViewHelper.php · 14](../web/ViewHelper.php#L14) v `render()` ključe polja pretvori v spremenljivke pogleda in zajame izpis HTML. [DB.php · 9](../web/model/DB.php#L9) v eni zahtevi ponovno uporabi isto povezavo PDO. [AbstractDB.php · 12](../web/model/AbstractDB.php#L12) loči branje s `query()` od pisanja z `modify()`.

<a id="baza"></a>
## 2. Zakaj je podatkovna baza takšna?

Odpri [ER-diagram](zrno-ER.png), [model za Workbench](../database/zrno.mwb) in [SQL](../database/schema.sql). Model ima **10 tabel in 12 tujih ključev**. PK enolično določa vrstico, FK zahteva obstoj povezanega zapisa.

| Tabele | Kaj predstavlja vrstica in zakaj |
|---|---|
| `users`, `customers` | Račun ima vlogo, e-pošto in stanje. Naslov potrebuje stranka. `customers.user_id` je PK in FK, zato ima račun največ en profil stranke. |
| `postal_codes` | Poštna številka določa ime pošte. Profil in dostava imata vsak svoj FK v isti šifrant. |
| `certificates` | Prstni odtis poveže osebno potrdilo z računom. `revoked_at` označuje preklic. |
| `coffees`, `images` | Kava predstavlja prodajno pakiranje. Ima lahko več slik, položaj je enoličen znotraj kave. |
| `ratings`, `cart_items` | Ključ je par stranke in kave. Isti kupec ima za isto kavo eno oceno in eno vrstico s količino. |
| `orders`, `order_items` | Glava hrani kupca, dostavo, čas in stanje. Postavka pove, katera kava, koliko kosov in po kakšni ceni. Ključ postavke je par naročila in kave. |

**Kako bi razložil tretjo normalno obliko?** Pri nas vsako polje hrani eno vrednost. Količina v košarici je odvisna od celotnega para kupec–kava. Pri naročilu bi s shranjenim krajem dobili odvisnost `id → delivery_postal_code → delivery_city`. Kraj zato hranimo samo v šifrantu. V [OrderDB.php · 26](../web/model/OrderDB.php#L26) pokaži `JOIN` in `p.city AS delivery_city`. V odgovoru je ime polja ostalo enako, zato Android še vedno dobi `city`.

**Zakaj vseeno kopiramo naslov, ime kave in ceno?** To so podatki ob nakupu. Ana naroči v Ljubljano po 9,90 €, se preseli v Maribor, prodajalec pa kavo preimenuje in podraži. Staro naročilo ohrani prejemnika, ulico, hišno številko, številko 1000, ime izdelka in ceno ob nakupu. Če spremenimo samo ime pošte v šifrantu, se novo ime pokaže tudi pri starih naročilih. Pokaži [OrderDB.php · 71](../web/model/OrderDB.php#L71) in [utemeljitev v poročilu](../report/ep_porocilo.tex).

**Kako smo nadgradili staro bazo?** [Skripta](../database/migrations/order-post.sh) naredi kopijo. [Migracija](../database/migrations/order-post.sql) preveri ujemanje krajev, doda FK in odstrani podvojeni stolpec. Na že nadgrajeni bazi je ne poganjaj znova.

<a id="katalog"></a>
## 3. Kaj lahko pokažem v katalogu?

### Anonimni ogled, podrobnosti in slike

Odpri [katalog](https://zrno.local/) brez prijave in izberi kavo. [CoffeeController.php · 9](../web/controller/shop/CoffeeController.php#L9) prebere parametre. [CoffeeDB.php · 15](../web/model/CoffeeDB.php#L15) vrne aktivne kave in prvo sliko po položaju. `LEFT JOIN` ohrani tudi kavo brez slike ali ocene. [CoffeeDB.php · 56](../web/model/CoffeeDB.php#L56) išče po enoličnem besedilnem imenu `slug` in posebej prebere vse slike. Pokaži [list.php](../web/view/shop/list.php) in [detail.php](../web/view/shop/detail.php). Pri deaktivirani kavi tudi neposredna povezava ne prikaže izdelka.

### Iskanje, filtri, razvrščanje in AJAX · UI1 in UI3

Vpiši **lavazza -forte**. Prva beseda mora biti prisotna, druga je izključena. V [CoffeeDB.php · 31](../web/model/CoffeeDB.php#L31) pokaži razdelitev na besede, `LIKE`, `NOT LIKE` in povezovanje z `AND`. Iskanje zajema ime, poreklo, praženje in opis. Znakoma `%` in `_` koda odvzame poseben pomen v vzorcu. Praženje ima svoj pogoj, razvrščanje uporablja vnaprej določene izraze SQL.

Odpri **F12 → Network**, spremeni filter in pokaži GET. [shop.js](../web/public/assets/js/shop.js) počaka 300 ms, prekliče prejšnji zahtevek, s `fetch` prebere HTML in zamenja vsebino `#results`. Posodobi tudi naslov strani in po potrebi navigacijo. Brez JavaScripta deluje običajna oddaja obrazca. Postavitev in odzivnost pokaži v [shop.css](../web/public/assets/css/shop.css).

### Ocene · UI4

Kot prijavljena stranka oddaj oceno 5, nato jo spremeni v 3. Število glasov ostane enako. [CoffeeController.php · 93](../web/controller/shop/CoffeeController.php#L93) preveri oddajo, [RatingDB.php · 15](../web/model/RatingDB.php#L15) vstavi ali posodobi oceno. [Shema](../database/schema.sql) omeji oceno na 1–5. [CoffeeDB.php · 15](../web/model/CoffeeDB.php#L15) računa `AVG` in `COUNT`. Ker se seznam poveže samo z naslovno sliko, tri slike ne potrojijo števila glasov. Izpis je v [rating-summary.php](../web/view/shop/rating-summary.php).

<a id="racun"></a>
## 4. Kako deluje račun stranke?

### Registracija in CAPTCHA · V1

1. Odpri [registracijo](https://zrno.local/index.php/register). [CustomerController.php · 245](../web/controller/shop/CustomerController.php#L245) pripravi žeton, pošte in sliko za [register.php](../web/view/shop/register.php).
2. Vnesi napačno kodo. [Captcha.php · 5](../web/service/Captcha.php#L5) ustvari pet številk, sliko PNG in ID izziva. Odgovor v seji velja deset minut. `verify()` porabi tudi napačen poskus. [captcha.js](../web/public/assets/js/captcha.js) osveži sliko brez izgube vpisanih gesel.
3. [CustomerController.php · 262](../web/controller/shop/CustomerController.php#L262) preveri žeton, vrednosti in CAPTCHA. [PersonalData.php · 6](../web/service/PersonalData.php#L6) preverja ime, priimek in e-pošto. [CustomerController.php · 315](../web/controller/shop/CustomerController.php#L315) preveri naslov in obstoj pošte. Seznam možnosti v brskalniku je mogoče obiti, zato preverjamo tudi na strežniku.
4. [CustomerDB.php · 99](../web/model/CustomerDB.php#L99) v eni transakciji ustvari račun in naslov. Če vpis naslova odpove, se razveljavi tudi račun. Enolična e-pošta prepreči dve registraciji z istim naslovom.

### Prijava, seja in odjava

Odpri [prijavo](https://zrno.local/index.php/login). [CustomerController.php · 40](../web/controller/shop/CustomerController.php#L40) preveri obrazec, `authenticate()` pokliče [CustomerDB.php · 8](../web/model/CustomerDB.php#L8) za aktivno stranko. `password_verify()` primerja geslo s shranjenim izvlečkom. Po uspehu PHP zamenja ID seje in v `$_SESSION` shrani `customer_id`.

**Kako naslednja stran ve, kdo sem?** [CustomerController.php · 14](../web/controller/shop/CustomerController.php#L14) nastavi sejni piškotek `ZRNOSESSID`. Brskalnik ga priloži naslednji zahtevi. [CustomerController.php · 92](../web/controller/shop/CustomerController.php#L92) ponovno preveri, ali je račun aktiven. [CustomerController.php · 113](../web/controller/shop/CustomerController.php#L113) ob odjavi preveri žeton in konča sejo. [session.js](../web/public/assets/js/session.js) obvesti druge zavihke. Košarica ostane v MySQL.

### Profil in menjava gesla

- **Profil.** Spremeni pošto in ponovno odpri profil. [CustomerController.php · 147](../web/controller/shop/CustomerController.php#L147) pripravi obrazec in v `edit()` preveri podatke. [CustomerDB.php · 66](../web/model/CustomerDB.php#L66) posodobi račun in naslov izbrane stranke. ID določi seja.
- **Geslo.** [CustomerController.php · 221](../web/controller/shop/CustomerController.php#L221) preveri trenutno geslo, ujemanje novih vnosov in razliko od starega. [CustomerDB.php · 28](../web/model/CustomerDB.php#L28) zapiše rezultat `password_hash()` le, če se stari izvleček medtem ni spremenil. Po uspehu se ID seje zamenja. Starega gesla ni mogoče prikazati iz izvlečka.

<a id="nakup"></a>
## 5. Kako iz košarice nastane naročilo?

### Dodaj, spremeni, odstrani, izprazni

V [košarico](https://zrno.local/index.php/cart) dodaj isto kavo dvakrat. Pokaži eno vrstico s količino 2. [CartController.php · 18](../web/controller/shop/CartController.php#L18) razloči štiri dejanja. [CartDB.php · 38](../web/model/CartDB.php#L38) vsebuje `add`, `update`, `remove` in `clear`. Pri spremembi ene postavke sta pomembna oba ID-ja. Brez pogoja za stranko bi lahko spremenil košarice drugih kupcev.

**Kdo določa ceno?** [CartDB.php · 10](../web/model/CartDB.php#L10) jo prebere iz kataloga. `summary()` množi cente s količino, torej 990 × 2 = 1980 centov. Prazna košarica ali deaktivirana kava prepreči zaključek. Deaktiviran artikel lahko odstraniš. Strežnik zavrne količino 0 in vrednosti nad 65535.

### Predračun in potrditev

| Kaj naredim | Kaj se zgodi na strežniku |
|---|---|
| Kliknem »Zaključi nakup« | [OrderDB.php · 50](../web/model/OrderDB.php#L50) sestavi naslov, postavke in znesek. [OrderController.php · 32](../web/controller/shop/OrderController.php#L32) v sejo shrani predračun in pripadajoči žeton. [checkout.php](../web/view/shop/checkout.php) ga prikaže. Prodajalec še ne vidi naročila. |
| Kliknem »Potrdi naročilo« | [OrderController.php · 61](../web/controller/shop/OrderController.php#L61) preveri in porabi žeton. Napačen ali že porabljen žeton povzroči 403. |
| Medtem se je spremenila cena ali količina | [OrderDB.php · 71](../web/model/OrderDB.php#L71) znotraj transakcije ponovno prebere podatke. Če se razlikujejo, razveljavi transakcijo. Splet vrne 409 in zahteva nov pregled. |
| Vse se ujema | PHP vstavi glavo v `orders`, postavke v `order_items`, izprazni košarico in izvede `commit()`. Privzeto stanje je `pending`. Ob izjemi uporabi `rollBack()`. |

**Kaj preprečuje dvojni nakup?** V isti seji se žeton porabi. Dve napravi imata različni seji, zato je pomembno še zaklepanje. V [CartDB.php · 10](../web/model/CartDB.php#L10) pokaži `FOR UPDATE`, v [OrderDB.php · 50](../web/model/OrderDB.php#L50) pa `FOR SHARE` za naslov. Ko prva transakcija uspešno izprazni košarico, druga za isti nakup nima več veljavnih postavk.

### Zgodovina in lastništvo

Odpri [Moja naročila](https://zrno.local/index.php/orders). [OrderController.php · 8](../web/controller/shop/OrderController.php#L8) brez ID-ja izbere seznam, z ID-jem podrobnosti. [OrderDB.php · 14](../web/model/OrderDB.php#L14) sešteje postavke po cenah ob nakupu. V `get()` poišči `WHERE id = :id AND customer_id = :customer_id`. Tuje in neobstoječe naročilo imata enak odgovor 404. [order-summary.php](../web/view/order-summary.php) uporabljata tudi stranka in prodajalec.

<a id="osebje"></a>
## 6. Kaj delata administrator in prodajalec?

### Kaj preverimo pred dostopom do administracije in prodaje?

1. Na [prijavi](https://zrno.local/index.php/login) vsi vnesejo e-pošto in geslo. [CustomerController.php · 40](../web/controller/shop/CustomerController.php#L40) najprej preveri stranko. [StaffController.php · 9](../web/controller/staff/StaffController.php#L9) preveri geslo osebja in v sejo shrani začasne podatke. Dostop do osebja je še zaprt.
2. [Potrditveni obrazec](../web/view/staff/confirm.php) pošlje na vrata 8443 samo enkratni žeton z veljavnostjo dveh minut. [Apache](../infra/apache/default-ssl.conf) na 443 streže trgovino, na 8443 pa med vzpostavljanjem povezave TLS zaprosi za osebno potrdilo. `SSLVerifyClient optional` dopušča tudi povezavo brez potrdila.
3. [StaffController.php · 34](../web/controller/staff/StaffController.php#L34) porabi žeton, zahteva `SSL_CLIENT_VERIFY = SUCCESS` in izračuna odtis SHA-256. [CertificateDB.php · 16](../web/model/CertificateDB.php#L16) poišče aktivni račun brez preklica. ID, vloga in različica gesla se morajo ujemati s prvim korakom. **Geslo prodajalca in potrdilo administratorja skupaj ne omogočata prijave.**
4. PHP zamenja ID seje in vrne uporabnika na 443. [StaffController.php · 68](../web/controller/staff/StaffController.php#L68) preverja veljavnost potrdila, aktivnost, vlogo, preklic in spremembo gesla. [index.php · 161](../web/public/index.php#L161) omeji dostop glede na vlogo. Odjava uporabi skupno spletno pot.

**Katero datoteko pokažem?** CA je izdajatelj, strežniško potrdilo potrjuje identiteto strežnika. Osebni PFX s ključem uvoziš v brskalnik. V obrazec za prodajalca naložiš njegov javni CRT. Geslo za uvoz PFX je ločeno od gesla uporabniškega računa. Pri menjavi vloge se odjavi in v Firefoxu izberi potrdilo za enkratno uporabo.

### Kaj lahko spreminja posamezna vloga?

| Prikaz | Izvedba |
|---|---|
| Administrator in njegov profil | [create-admin.php](../database/create-admin.php) ustvari račun in izpiše začetno geslo. [Skripta za stare testne račune](../database/set-staff-password.php) lahko zamenja pozabljeno geslo. Indeks `one_admin` v shemi dovoli največ enega administratorja. [AdminController.php · 53](../web/controller/staff/AdminController.php#L53) in [AdminDB.php · 31](../web/model/AdminDB.php#L31) urejata ime, priimek ter e-pošto. |
| Lastno geslo osebja | **Profil → Spremeni geslo** odpre [obrazec](../web/view/shop/password.php). [StaffController.php · 88](../web/controller/staff/StaffController.php#L88) preveri CSRF, trenutno geslo in dva vnosa novega gesla. [AdminDB.php · 39](../web/model/AdminDB.php#L39) shrani novo zgoščeno geslo. Druge seje izgubijo dostop ob naslednji zahtevi. |
| Prodajalci | [AdminController.php · 103](../web/controller/staff/AdminController.php#L103) preveri javno potrdilo. [AdminDB.php · 50](../web/model/AdminDB.php#L50) pri dodajanju shrani tudi zgoščeno začetno geslo, ob menjavi potrdila označi staro kot preklicano in zapiše novega. `setActive()` omogoči ali onemogoči dostop. |
| Profil prodajalca in stranke | [SellerController.php · 133](../web/controller/staff/SellerController.php#L133) posodobi lastni profil. `saveCustomer()` pri novi stranki zahteva geslo ter uporabi preverjanje in model registracije. [SellerDB.php · 27](../web/model/SellerDB.php#L27) spremeni aktivnost stranke. |
| Artikli | [SellerController.php · 165](../web/controller/staff/SellerController.php#L165) preveri podatke iz [coffee-fields.php](../web/view/staff/coffee-fields.php). [SellerDB.php · 57](../web/model/SellerDB.php#L57) shrani novo ali obstoječo kavo. `setCoffeeActive()` spremeni vidnost. Mehki izbris ohrani povezave s preteklimi nakupi. |
| Več slik, zamenjava in brisanje · UI2 | [CoffeeImages.php · 8](../web/service/CoffeeImages.php#L8) preveri prenos, velikost do 2 MiB, vsebino in tip JPG, PNG ali WebP. Datoteka dobi naključno ime v `web/public/uploads`. [SellerDB.php · 102](../web/model/SellerDB.php#L102) shrani pot in položaj ali zamenja izbrano sliko. [coffee-images.js](../web/public/assets/js/coffee-images.js) omogoča označitev in preklic izbrisa pred shranjevanjem. Strežnik preveri, ali slika pripada kavi, nato odstrani zapis. Po potrditvi transakcije počisti le naložene datoteke iz mape uploads. |
| Pregled in obdelava naročil | [SellerController.php · 47](../web/controller/staff/SellerController.php#L47) loči seznam, podrobnosti in spremembo stanja. [SellerDB.php · 142](../web/model/SellerDB.php#L142) omogoča filter in uvrsti neobdelana naročila na vrh. Prikaz je v [seller-orders.php](../web/view/staff/seller-orders.php). |

**Kdaj je dovoljen storno?** V [SellerDB.php · 162](../web/model/SellerDB.php#L162) pokaži dovoljene prehode.

```text
Oddano (pending) ──┬── Potrjeno (confirmed) ── Stornirano (reversed)
                   └── Preklicano (cancelled)
```

Storno velja le za potrjeno naročilo. Preklic in storno sta končni stanji. Če dva prodajalca odpreta isto oddano naročilo, pogoj `AND status = :previous` dovoli prvo veljavno spremembo. Drugi poskus ne spremeni nobene vrstice in krmilnik vrne 409. Storno tu pomeni spremembo stanja, brez bančne transakcije.

<a id="android"></a>
## 7. Kako se povežeta Android in PHP?

**Pokaži živo povezavo.** V brskalniku na Ubuntuju odpri [seznam JSON](https://zrno.local/api/coffees). Izberi ID iz odgovora in ga dodaj na konec poti, na primer `/api/coffees/5`. Na telefonu odpri isti artikel. Android pozna naslov API-ja, za dostop do MySQL skrbi PHP.

[CoffeeApi.kt · 28](../android/app/src/main/java/si/zrno/app/CoffeeApi.kt#L28) nastavi OkHttp, naslov `https://zrno.local/api/` in preslikavo imena na `192.168.56.101`. [Omrežna konfiguracija](../android/app/src/main/res/xml/network_security_config.xml) določa zaupanje CA. Če virtualka dobi drug IP, preveri preslikavo. [MainActivity.kt · 49](../android/app/src/main/java/si/zrno/app/MainActivity.kt#L49) poveže [postavitve XML](../android/app/src/main/res/layout/) s Kotlinom. `showPage()` preklaplja vidne dele zaslona. [AccountModel.kt · 22](../android/app/src/main/java/si/zrno/app/AccountModel.kt#L22) in [ShopModel.kt · 24](../android/app/src/main/java/si/zrno/app/ShopModel.kt#L24) hranita stanje, ki ga zaslon opazuje prek `collect`. Pri nalaganju podrobnosti pokaži `Dispatchers.IO`, da omrežje ne blokira uporabniškega vmesnika.

Vse spodnje poti se začnejo z `/api/`. [Celotni primeri zahtev in odgovorov](API.md).

| Storitev | Android | PHP in pot |
|---|---|---|
| Katalog in podrobnosti | [MainActivity.kt · 245](../android/app/src/main/java/si/zrno/app/MainActivity.kt#L245) in [CoffeeApi.kt · 71](../android/app/src/main/java/si/zrno/app/CoffeeApi.kt#L71) pretvorita JSON v seznam in podrobnosti. | [CoffeeApiController.php · 7](../web/controller/api/CoffeeApiController.php#L7) obravnava GET `coffees` in GET `coffees/{id}`. |
| A1 · Prijava in odjava | [AccountScreen.kt · 23](../android/app/src/main/java/si/zrno/app/AccountScreen.kt#L23) → [AccountModel.kt · 26](../android/app/src/main/java/si/zrno/app/AccountModel.kt#L26) → [AccountApi.kt · 61](../android/app/src/main/java/si/zrno/app/AccountApi.kt#L61). OkHttp uporablja `CookieJar`, ki hrani sejni piškotek v pomnilniku. | [CustomerApiController.php · 50](../web/controller/api/CustomerApiController.php#L50) uporabi skupno preverjanje gesla. POST `login` vrne tudi žeton za POST `logout`. |
| A2 · Profil in geslo | [AccountScreen.kt · 62](../android/app/src/main/java/si/zrno/app/AccountScreen.kt#L62) izbere prikazane kontrole. [AccountApi.kt · 76](../android/app/src/main/java/si/zrno/app/AccountApi.kt#L76) bere in spreminja podatke. | [CustomerApiController.php · 90](../web/controller/api/CustomerApiController.php#L90) za GET `profile` vrne profil, pošte in žetona. PATCH `profile` spremeni izbrana polja. POST `profile/password` preveri staro geslo. |
| A3 · Vse slike | [MainActivity.kt · 301](../android/app/src/main/java/si/zrno/app/MainActivity.kt#L301) gre skozi vse fotografije in za vsako ustvari pogled. Ob napaki prikaže nadomestilo. | Podrobnosti kave vrnejo seznam `images`. [CoffeeApi.kt · 86](../android/app/src/main/java/si/zrno/app/CoffeeApi.kt#L86) nato prenese posamezno sliko. |
| A4 · Košarica in nakup | [CartScreen.kt · 71](../android/app/src/main/java/si/zrno/app/CartScreen.kt#L71) prikaže predračun. [ShopModel.kt · 66](../android/app/src/main/java/si/zrno/app/ShopModel.kt#L66) ob potrditvi pokliče [ShopApi.kt · 65](../android/app/src/main/java/si/zrno/app/ShopApi.kt#L65). | [CartApiController.php · 89](../web/controller/api/CartApiController.php#L89) za GET `checkout` vrne žeton. POST `orders` uporabi isti postopek kot spletna oddaja. |
| A5 · Skupna košarica | [ShopModel.kt · 31](../android/app/src/main/java/si/zrno/app/ShopModel.kt#L31) osveži stanje. `add()` prebere količino in pošlje novo. [ShopApi.kt · 45](../android/app/src/main/java/si/zrno/app/ShopApi.kt#L45) pozna dodajanje, urejanje in odstranitev. | [CartApiController.php · 47](../web/controller/api/CartApiController.php#L47) za GET `cart` vrne tudi žeton. PUT in DELETE `cart/items/{id}` spremenita isto tabelo `cart_items` kot splet. |
| A6 · Zgodovina | [OrdersScreen.kt · 22](../android/app/src/main/java/si/zrno/app/OrdersScreen.kt#L22) izriše seznam ali podrobnosti. [ShopApi.kt · 70](../android/app/src/main/java/si/zrno/app/ShopApi.kt#L70) razčleni odgovor. | [CartApiController.php · 120](../web/controller/api/CartApiController.php#L120) za GET `orders` in GET `orders/{id}` omeji dostop na prijavljenega kupca. |

**Zakaj se napravi ujemata?** Vsaka ima svojo sejo, obe pa prideta do istega ID-ja kupca. Košarico znova preberemo ob osvežitvi. PUT nastavi končno količino, zato dve enaki zahtevi za količino 3 pustita 3 kose. Če napravi hkrati pošljeta različni količini, lahko zadnji zapis prepiše prejšnjega.

**Kaj če med potrditvijo zmanjka omrežja?** [ShopModel.kt · 66](../android/app/src/main/java/si/zrno/app/ShopModel.kt#L66) ob negotovem izidu opozori uporabnika. Najprej preveri zgodovino, saj je strežnik morda že ustvaril naročilo. Pri spremenjenem predračunu aplikacija pridobi sveže podatke.

<a id="varnost"></a>
## 8. Kaj pokažem, če profesor vpraša o varnosti?

| Vprašanje | Odgovor in dokaz |
|---|---|
| Zakaj HTTPS? | Varuje prenos. [index.php · 51](../web/public/index.php#L51) pri zahtevah za račun preusmeri HTTP GET na HTTPS, nezavarovan POST pa zavrne s 403. [ApiController.php · 8](../web/controller/api/ApiController.php#L8) za račun in nakup preveri HTTPS, metodo ter obliko JSON. |
| Kako preprečite vrivanje SQL? | [AbstractDB.php · 12](../web/model/AbstractDB.php#L12) loči besedilo SQL od vrednosti s `prepare` in `execute`. [CoffeeDB.php · 47](../web/model/CoffeeDB.php#L47) izbere dovoljeni izraz za razvrščanje iz kode. |
| Kaj če nekdo v ime napiše HTML? | [header.php · 3](../web/view/shop/header.php#L3) v `escape()` uporabi `htmlspecialchars`. Pri izpisu v HTML se posebni znaki prikažejo kot besedilo. Pokaži uporabo v [detail.php](../web/view/shop/detail.php). |
| Zakaj žeton poleg piškotka? | Brskalnik piškotek priloži sam. [CartController.php · 18](../web/controller/shop/CartController.php#L18) zahteva še vrednost iz obrazca, ki se mora ujemati z žetonom v seji. Primerjavo opravi `hash_equals`. |
| Kaj ščiti sejo? | [CustomerController.php · 14](../web/controller/shop/CustomerController.php#L14) nastavi Secure, HttpOnly in SameSite=Lax. Po prijavi zamenja ID seje. Preverjanje uporabnika in vloge se izvaja na strežniku. |
| Zakaj skrit gumb ni dovolj? | Pot je mogoče zahtevati neposredno. [index.php · 161](../web/public/index.php#L161) preveri vlogo, [OrderDB.php · 26](../web/model/OrderDB.php#L26) pa pri stranki še lastništvo konkretnega naročila. |

**Uporabne kode HTTP.** 401 pomeni manjkajočo prijavo, 403 zavrnjen dostop ali napačen žeton, 404 manjkajoč ali tuj zapis, 405 nedovoljeno metodo, 409 spor s trenutnim stanjem, 422 neveljaven vnos. [Podrobnejši zapiski](POMEMBNO-varnost.md).

**Pošteno povej omejitve.** Registracija ima CAPTCHA, potrditvena e-pošta V2 ni izvedena. Preklic v tabeli `certificates` je preverjanje aplikacije, ločeno od seznama preklicanih potrdil CA.

<a id="vaja"></a>
## 9. Poskusni zagovor v paru

**Prvi krog, demonstracija.** Pripravi testno stranko na obeh napravah in uporabi testno naročilo.

1. Pokaži diagram in obe povezavi s poštami. V katalogu poišči `lavazza -forte` in odpri podrobnosti.
2. Pokaži napačno CAPTCHA, nato se prijavi z obstoječo stranko. Spremeni oceno in dvakrat dodaj isto kavo.
3. Na telefonu odpri košarico, spremeni količino in osveži splet. Na spletu odpri predračun, na telefonu spremeni količino, nato na spletu potrdi zastareli predračun. Pričakuj nov pregled.
4. Potrdi pravilni predračun samo enkrat. Zapiši številko naročila. Kot prodajalec ga potrdi, na telefonu ponovno odpri zgodovino.
5. Pokaži zamenjavo slike na testnem artiklu. Kot administrator pokaži seznam prodajalcev. Za prikaz obrazca ni treba preklicati veljavnega potrdila.

**Drugi krog, vprašanja brez gledanja odgovorov.** Pri vsakem poišči datoteko, razloži odločitev in napovej posledico spremembe.

1. Kje se GET in POST za isto pot ločita? Kaj naredi 303 po shranjevanju? Zakaj na vrata 8443 pošljemo samo enkratni žeton?
2. Kateri dve povezavi vodita v šifrant pošt? Kaj se zgodi ob selitvi in kaj ob preimenovanju pošte?
3. Zakaj tri slike iste kave ne potrojijo števila ocen?
4. Kdo določi kupca in ceno? Kaj bi šlo narobe, če bi zaupali vrednostma iz obrazca?
5. Kje se predračun spremeni v naročilo? Kaj se zgodi ob napaki pri drugi postavki?
6. Zakaj žeton ene seje sam ne prepreči dvojnega nakupa z dveh naprav?
7. Katera vrstica SQL prepreči ogled tujega naročila in katera prepreči drugo odločitev prodajalca?
8. Kaj se zgodi po deaktivaciji že prijavljenega prodajalca? Kje to preverimo?
9. Kako slediš kliku na telefonu od gumba prek JSON do MySQL in nazaj?
10. Kaj preveriš, če se po potrditvi nakupa izgubi odgovor?

**Dokaz s testi.** V korenu projekta zaženi `bash tests/database.sh --all`. [Skripta](../tests/database.sh) uporablja začasno bazo. [Test naročil](../tests/orders.php) preverja tudi selitev in spremembo cene, [test nakupa](../tests/checkout.php) preverja predračun, [spletni testi](../tests/https.py) pa zahteve prek Apacheja. Prikaz in povezavo dejanske Android aplikacije preveri posebej na emulatorju.

**Tretji krog, menjava vlog.** Vzemita po eno vprašanje s področja drugega. Prvo minuto odgovarjaj brez kode. Nato odpri metodo, pokaži ključno vrstico in napovej posledico, če jo spremenimo. Kolega šele nato razkrije podvprašanje. Vsak odgovor ima tri možne točke, po eno za razlago, dokaz v kodi in pravilno napoved. Pri manj kot treh ga ponovita ob koncu.

**Navodilo za samostojno vajo z asistentom.** Priloži ta vodič in povej, ali si A ali B. »Najprej razloži en sklop iz dela drugega člana na konkretnem primeru. Nato nastopi kot profesor. Postavi samo eno vprašanje, počakaj na odgovor in me prosi, naj pokažem kodo. Postavi podvprašanje o napaki. Šele potem oceni vse tri dele odgovora in pojasni vrzeli. Izmenjuj področji obeh članov, dokler ne pokrijeva vsega.«
