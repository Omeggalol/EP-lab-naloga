# Zrno za Android

Obiskovalec si lahko brez prijave ogleda ponudbo. Prijava bo potrebna ob prvem dostopu do osebnih podatkov ali košarice.

## Izvedeni del — katalog

V glavi je znamka Zrno. Na seznamu je desno gumb Osveži, pri podrobnostih pa Nazaj. Svetlo ozadje, temno zeleni poudarki, tanke ločnice in serifni naslov sledijo spletni trgovini v [shop.css](../web/public/assets/css/shop.css).

| Zaslon | Vsebina in dejanja |
| --- | --- |
| Katalog kav | Ime, poreklo, masa, praženje in cena. Dotik vrstice odpre izbrano kavo. |
| Podrobnosti | Isti podatki, opis in fotografije po vrstnem redu API-ja. Nazaj vrne obiskovalca na prejšnji položaj seznama. |
| Prazna ponudba ali napaka | Sporočilo in možnost osvežitve. Napaka posamezne slike ne skrije opisa ali cene. |

### Kako razložiti kodo

- Podobno kot v [vaji s števcem](../vaje/MainActivity.kt) poveže MainActivity zaslon s Kotlinom prek View Binding. Ob zasuku si zapomni ID kave. Vrednost 0 označuje seznam.
- [activity_main.xml](app/src/main/res/layout/activity_main.xml) vsebuje seznam in prikaz podrobnosti. Adapter napolni [coffee.xml](app/src/main/res/layout/coffee.xml) za vsako vrstico. Isti prikaz je vključen na vrhu podrobnosti. [photo.xml](app/src/main/res/layout/photo.xml) predstavlja eno fotografijo.
- Po vzoru android-ws.zip zaslon sproži zahtevo in prikaže rezultat ali napako. [CoffeeApi.kt](app/src/main/java/si/zrno/app/CoffeeApi.kt) izvede GET prek HttpsURLConnection in prebere JSON. MainActivity uporabi Dispatchers.IO za omrežje in dekodiranje, nato posodobi poglede na glavni niti.
- GET /api/coffees vrne aktivne kave. GET /api/coffees/{id} doda opis in relativne poti slik. PHP filtrira neaktivne izdelke. Ob menjavi zaslona aplikacija prekliče opravilo, da pozen odgovor ne zamenja novega prikaza.

### Ročni preizkus

1. Na virtualki zaženi Apache in MySQL. V brskalniku emulatorja preveri https://zrno.local/index.php/api/coffees. Pričakuj tabelo JSON. Gostitelj mora biti dosegljiv z naprave, ime se mora ujemati s potrdilom in aplikacija mora zaupati izdajatelju. Če uporabljaš drug naslov, spremeni base v CoffeeApi.kt. Ohrani končno poševnico.
2. V Android Studiu zaženi app na API 28 ali novejšem. Primerjaj ceno in težo prve kave z JSON. Odpri kavo in primerjaj opis ter slike z odgovorom za njen ID.
3. Zavrti napravo, preveri izbrano kavo in se vrni na seznam. Izklopi omrežje, izberi Osveži in preveri sporočilo. Ponovno vklopi omrežje in osveži ponudbo.

## Načrt nadaljnjih zaslonov

Po uvedbi prijave bo spodnja vrstica vsebovala Kave, Košarica in Moj račun. Naročila bodo dostopna iz računa. Ob prijavi se uporabnik vrne na zaslon, kjer je začel. Vse poti in polja določa [pogodba API](../docs/API.md).

| Korak | Zaslon in pot uporabnika | Podatki in odziv |
| --- | --- | --- |
| A1 | Moj račun → e-pošta in geslo → Prijava. Po prijavi prikaži ime in Odjava. | POST /api/login. Skupni odjemalec hrani sejni piškotek. POST /api/logout pošlje logoutToken in ob uspehu počisti sejo. |
| A2 | Moj račun → Uredi profil. Ime, priimek, e-pošta, ulica, hišna številka in izbira pošte. Ločen obrazec za trenutno geslo in dva vnosa novega. | GET /api/profile priskrbi pošte in žetona. PATCH /api/profile pošlje spremembe s profileToken. POST /api/profile/password uporabi passwordToken in prevzame nov piškotek. |
| A4 | Podrobnosti → Dodaj v košarico → količina, odstrani, vmesni zneski in skupaj → Zaključi nakup. | GET /api/cart vrne cartToken. PUT /api/cart/items/{id} nastavi končno količino, DELETE odstrani izdelek. Umaknjene kave je mogoče le odstraniti. |
| A4 | Predračun prikaže naslov, izdelke, količine, cene in znesek. Prekliči vrne v košarico. | Ob canCheckout pridobi GET /api/checkout. Šele Potrdi naročilo pošlje POST /api/orders s checkoutToken. Ob spremembi zahtevaj novo potrditev. Ob uspehu prikaži številko naročila. |
| A5 | Košarica → Osveži. Preizkus z isto stranko v spletni trgovini in aplikaciji. | Ob odprtju in osvežitvi GET /api/cart nadomesti celoten prikaz. Po spremembah uporabi vrnjeno košarico, tudi za skupni znesek. |
| A6 | Moj račun → Moja naročila → izbrano naročilo. | GET /api/orders vrne številko, čas, statusLabel in znesek. GET /api/orders/{id} vrne tudi naslov in postavke ob nakupu. |

Ob poteku seje ponudi prijavo. Če strežnik zavrne žeton, znova pridobi podatke za zadevni obrazec. Pri neuspešni oddaji naročila naj stranka pred ponovitvijo preveri zgodovino.

## Izvedba A4–A6

- [CartScreen.kt](app/src/main/java/si/zrno/app/CartScreen.kt) poveže XML košarico z gumbi po vzoru vaje s števcem. Pri dodajanju aplikacija prebere trenutno količino in žeton, nato pošlje končno količino. Pri vsaki spremembi zamenja prikaz s celotno košarico iz odgovora. Cene in seštevke določi strežnik.
- [ShopApi.kt](app/src/main/java/si/zrno/app/ShopApi.kt) za košarico, predračun in naročila uporablja isti odjemalec OkHttp in sejni piškotek kot prijava. [ShopModel.kt](app/src/main/java/si/zrno/app/ShopModel.kt) izvaja zahteve zunaj glavne niti. Po vzoru vaje `android-ws.zip` med čakanjem prikaže nalaganje, nato podatke ali sporočilo o napaki.
- Predračun v [purchase_summary.xml](app/src/main/res/layout/purchase_summary.xml) prikaže podatke iz `GET /api/checkout`. Gumb **Potrdi naročilo** pošlje žeton strežniku. Če se podatki medtem spremenijo, aplikacija pridobi nov predračun in znova počaka na potrditev.
- [OrdersScreen.kt](app/src/main/java/si/zrno/app/OrdersScreen.kt) prikaže seznam naročil in podrobnosti. Oznako trenutnega stanja, dostavni naslov ter cene ob nakupu prebere iz odgovora API-ja.

### Ročni preizkus nakupa

1. V katalogu brez prijave izberi kavo in tapni **Dodaj v košarico**. Prijavi se s testnim računom. V košarici preveri dodano kavo, spremeni količino in jo odstrani.
2. V spletni trgovini se prijavi z istim testnim računom. Spremeni količino na spletu in v aplikaciji tapni **Osveži**. Nato spremeni količino v aplikaciji, osveži spletno košarico in primerjaj postavke ter skupni znesek.
3. Odpri predračun in ga prekliči. Preveri, da košarica ostane. Predračun odpri znova, spremeni količino v brskalniku in tapni **Potrdi naročilo**. Preveri, da aplikacija pokaže nov predračun in počaka na novo potrditev.
4. Potrdi nakup s testnim računom. Preveri številko naročila, prazno košarico ter stanje, naslov in postavke v **Moj račun → Moja naročila**.
