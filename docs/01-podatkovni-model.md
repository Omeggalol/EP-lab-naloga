# Zrno · 1. Zasnova baze v MySQL Workbenchu

V Workbenchu izberi **File → Open Model**, odpri [zrno.mwb](../database/zrno.mwb) in v razdelku **EER Diagrams** dvoklikni **Zrno**. Za ogled modela ne potrebuješ povezave s strežnikom. Za zdaj ostaneva pri risbi.

![Diagram Zrno z desetimi tabelami in dvanajstimi povezavami](zrno-ER.png)

## Najprej poglej tri modre tabele

Predstavljaj si, da se registrira Ana Novak, ki živi na Šolski ulici 12a v Ljubljani. Izmišljeni podatki v spodnji tabeli ponazarjajo, kako razdeliva njen profil.

| Tabela | Primer podatkov | Zakaj je ločena |
| --- | --- | --- |
| `users` | `id = 7`, Ana Novak, `ana@example.test`, `role = customer` | Ime, priimek, e-pošto in zgoščeno geslo imajo tudi prodajalci in administrator. |
| `customers` | `user_id = 7`, Šolska ulica, `12a`, `postal_code = 1000` | Naslov potrebuje samo stranka. Hišna številka je besedilo, ker lahko vsebuje črko. |
| `postal_codes` | `code = 1000`, `city = Ljubljana` | Vse stranke z isto poštno številko se sklicujejo na isto vrstico. |

V Workbenchu dvoklikni **customers**. V zavihku **Columns** poglej `user_id`, nato v **Foreign Keys** primerjaj obe povezavi.

- **PK** je primarni ključ. Enolično določa vrstico. Ker je `customers.user_id` primarni ključ, ima račun 7 največ en profil stranke.
- **FK** je tuji ključ. Isti `user_id` se sklicuje na `users.id`. Profil brez obstoječega uporabnika zato ne more nastati.
- `customers.postal_code` je tuji ključ do `postal_codes.code`. Številka 1000 se lahko ponovi pri več strankah.
- **NN** pomeni obvezno vrednost, **UQ** enoličnost in **AI** samodejno številčenje. Pri `users.id` označiva AI. Pri `customers.user_id` uporabiva že ustvarjeni ID.

**Preizkus na papirju.** Če se registrira še Rok iz Ljubljane, dobita tabeli `users` in `customers` vsaka po eno novo vrstico. V `postal_codes` ostane ena vrstica za 1000. Če dodava prodajalca, dobi račun v `users`, njegovega naslova pa ne shraniva. Anonimnega obiskovalca v bazo ne vpisujeva.

## Kako bereva preostale povezave

Krožec na koncu črte pomeni, da je povezava lahko prazna. Črtica pomeni en zapis, razcep pa več zapisov. Polna črta pomeni, da je tuji ključ del primarnega ključa v podrejeni tabeli. Pri črtkani povezavi ima podrejena tabela svoj neodvisni ključ.

| Sklop | Tabela | Kaj predstavlja ena vrstica |
| --- | --- | --- |
| Računi | `certificates` | Eno osebno potrdilo prodajalca ali administratorja. Hraniva njegov prstni odtis in morebitni čas preklica. |
| Katalog | `coffees` | En prodajni artikel, denimo illy Classico Espresso, 250 g, 9,90 €. `active = 0` ga umakne iz ponudbe in ohrani zgodovino. |
| Nakup | `cart_items` | Količina ene kave v košarici ene stranke. Par `(customer_id, coffee_id)` je primarni ključ. |
| Nakup | `orders` | Eno oddano naročilo s kupcem, prejemnikom, naslovom, časom in stanjem. |
| Nakup | `order_items` | Ena vrsta kave v naročilu, njeno ime, cena na enoto in količina. Ključ je `(order_id, coffee_id)`. |
| Razširitev | `images` | Ena slika kave s potjo, opisom in položajem. Ista kava ima lahko več slik. |
| Razširitev | `ratings` | Ocena od 1 do 5. Par `(customer_id, coffee_id)` omogoča eno oceno posamezne stranke za posamezno kavo. |

## Katalog, slike in ocene

V diagramu poišči zeleno tabelo `coffees` in sledi povezavama do vijoličnih tabel `images` in `ratings`. V [vzorčnih podatkih](../database/seed.sql) je 30 kav v zrnju. Spodnje slike in ocene so primeri za razmislek.

### Kaj kupi stranka?

Ena vrstica v `coffees` predstavlja eno pakiranje. illy Classico Espresso ima opis, poreklo Brazilija, srednje praženje, maso 250 g in ceno 9,90 €. `weight_grams` mora biti pozitiven, `price_eur` pa je nenegativno decimalno število z dvema mestoma za vejico. `slug` je enoličen zapis za spletni naslov, denimo `illy-classico-espresso-250`. Tabele med seboj povezujeva prek `id`.

Če dodava 500 g iste kave, dobi novo vrstico, svoj ID, ceno in ločene ocene. Če bova želela skupne opise in ocene za vse velikosti, bova ločila kavo od pakiranja. Ob deaktivaciji (`active = 0`) morata seznam in stran s podrobnostmi kavo skriti tudi ob neposrednem obisku povezave.

### Kaj preprečujeta ključa?

V Workbenchu dvoklikni vsako od vijoličnih tabel in odpri **Indexes**.

| Tabela | Ključ | Primer |
| --- | --- | --- |
| `images` | `UNIQUE (coffee_id, position)` | Kava 1 ima na položaju 1 fotografijo embalaže in na položaju 2 zrna. Kava 2 lahko prav tako uporabi položaj 1. |
| `ratings` | `PRIMARY KEY (customer_id, coffee_id)` | Ana lahko oceni več kav, za isto kavo pa ima eno oceno. Ob spremembi posodobiva obstoječo vrstico. |

Pri sliki `path` pove, kje je datoteka, `alt_text` pa opiše njeno vsebino. Predlagava, da se kot naslovna prikaže slika z najnižjim položajem.

### Preizkus na papirju

Ana da kavi 5, Rok pa 3. Povprečje je 4. Če Ana oceno spremeni na 4, sta v bazi še vedno dve oceni, povprečje pa je 3,5. Baza z omejitvijo `CHECK` dovoli le ocene od 1 do 5. PHP mora ID stranke vzeti iz prijavljene seje.

```sql
SELECT COUNT(*) AS stevilo_ocen, AVG(score) AS povprecje
FROM ratings
WHERE coffee_id = 1;
```

Pri kavi brez ocen dobiva število 0 in povprečje `NULL`. V trgovini zato prikaževa »Še brez ocen«. Povprečje izračunava sproti, tako da ga ob spremembi ocene ni treba popravljati še v tabeli `coffees`.

## Košarica na spletu in telefonu

V Workbenchu dvoklikni `cart_items`. Pod **Indexes → PRIMARY** sta skupaj označena `customer_id` in `coffee_id`. Pod **Foreign Keys** preveri, da vodita do `customers.user_id` in `coffees.id`. Količina `quantity` velja za ta par. V tem primeru sta Ana in Rok prijavljena vsak s svojim računom.

| customer_id | coffee_id | quantity | Kaj vidi kupec |
| --- | --- | --- | --- |
| 7 | 1 | 2 | Ana ima dve vrečki kave illy. |
| 7 | 2 | 1 | Ana ima še eno vrečko kave Lavazza. |
| 8 | 1 | 1 | Rok ima eno vrečko kave illy. |

Če Ana na telefonu spremeni količino kave illy na tri, mora PHP pri posodobitvi uporabiti oba dela ključa.

```sql
UPDATE cart_items
SET quantity = :quantity
WHERE customer_id = :customer_id AND coffee_id = :coffee_id;
```

PHP iz prijavljene seje dobi ID 7, iz zahtevka pa ID kave 1 in količino 3. Če bi v pogoju ostal samo kupec, bi spremenila tudi količino kave Lavazza. Če bi ostala samo kava, bi spremenila tudi Rokovo košarico. Za odstranitev uporabiva `DELETE` z enakim pogojem. Pravilo `CHECK (quantity > 0)` zavrne ničlo.

**Preizkus za razširitev A5.** Po spremembi na telefonu Ana osveži spletno stran. Pričakujeva tri vrečke kave illy in eno kave Lavazza. Rok mora še vedno videti eno kavo illy. Obe napravi prek PHP bereta iste vrstice v MySQL. Navodila dopuščajo ročno osvežitev. To je načrt preizkusa za čas, ko bosta oba vmesnika delovala.

**Kaj če prodajalec kavo deaktivira?** Sprememba `active` na 0 ne sproži `ON DELETE CASCADE`, zato postavka ostane v košarici. Predlagava, da jo označiva kot nedostopno in kupcu omogočiva odstranitev. Ob oddaji naročila mora strežnik ponovno preveriti razpoložljivost in trenutno ceno.

## Od košarice do naročila

1. Ana izbere dve vrečki kave z ID 1. V `cart_items` dobiva eno vrstico s podatki `(7, 1, 2)`. Ko doda še eno vrečko iste kave, se količina spremeni na 3. Če jo odstrani, je količina spet 2.
2. Za predračun izračunava **2 × 9,90 € = 19,80 €**. Prodajalec tu še nima naročila za obdelavo.
3. Ko Ana potrdi nakup, bova v eni transakciji ustvarila naročilo v `orders`, zapisala njegove postavke v `order_items` in izpraznila njeno košarico. Ob napaki bova vse tri spremembe razveljavila.
4. Novo naročilo dobi stanje `pending`. Prodajalec ga lahko potrdi (`confirmed`) ali prekliče (`cancelled`). Stornira lahko samo potrjeno naročilo (`confirmed → reversed`).

**Zakaj ni tabele `carts`?** Predpostavljava eno trenutno košarico na račun. Vse vrstice z `customer_id = 7` sestavljajo Anino košarico. Enake podatke bosta lahko prebrala splet in Android. Prazna košarica pomeni nič vrstic.

### Glava naročila in postavke

Če Ana naroči dve pakiranji illy po 9,90 € in eno kavo Lavazza po 29,90 €, v `orders` nastane ena vrstica, recimo s številko 42. V `order_items` nastaneta dve vrstici. Sestavljeni ključ `(order_id, coffee_id)` pomeni, da za vsako vrsto kave v naročilu hraniva eno količino. Skupaj so to tri vrečke za 49,70 €.

Pri prikazu podrobnosti preveriva številko naročila in kupca iz seje. Rok s spremembo številke v URL-ju ne sme videti Aninega naročila. Za zgodovino uporabiva cene iz postavk in vključiva vsa štiri stanja.

```sql
SELECT o.id, o.status, SUM(i.quantity * i.unit_price_eur) AS total
FROM orders o
JOIN order_items i ON i.order_id = o.id
WHERE o.customer_id = :customer_id
GROUP BY o.id, o.status
ORDER BY o.id DESC;
```

Pri potrditvi nakupa ponovno preveriva vsebino košarice in cene. Če se razlikujejo od predračuna, kupcu pokaževa nov povzetek. Pri sočasni oddaji s telefona in spleta morava znotraj transakcije zakleniti postavke košarice in ponovno preveriti, da košarica ni prazna.

### Obdelava naročil in certifikati

Prodajalec sme potrditi ali preklicati le neobdelano naročilo. Če dva prodajalca odpreta isto naročilo, mora odločitev prvega veljati tudi po kliku drugega. Pri spremembi zato preveriva še trenutno stanje. Tako je videti primer za storno.

```sql
UPDATE orders SET status = 'reversed'
WHERE id = :order_id AND status = 'confirmed';
```

Če se ne spremeni nobena vrstica, preveriva, ali naročilo obstaja in v katerem stanju je. Uspeh prikaževa le ob eni spremenjeni vrstici.

Pri osebju Apache preveri potrdilo X.509. PHP mora prstni odtis preverjenega potrdila povezati z `certificates.fingerprint_sha256` in prek `user_id` poiskati aktiven račun ustrezne vloge. `BINARY(32)` pomeni 32 bajtov odtisa SHA-256. `revoked_at` z datumom označuje preklic. Novi certifikat iste osebe dobi svojo vrstico, stari ostane preklican.

## Kaj pojasniva na zagovoru

**Tretja normalna oblika.** Najin šifrant predpostavlja, da poštna številka določa ime pošte. V tabeli `orders` bi veljalo `id → delivery_postal_code → delivery_city`. To tranzitivno odvisnost odstraniva tako, da ime pošte hraniva samo v `postal_codes.city`. Na isti ključ `postal_codes.code` kažeta `customers.postal_code` in `orders.delivery_postal_code`. Pri sestavljenem ključu košarice je količina odvisna od obeh delov ključa, saj lahko različni kupci izberejo različne količine iste kave.

**Primer za zagovor.** Ana naroči kavo na naslov v Ljubljani (1000), nato se preseli v Maribor (2000). Profil ima zdaj številko 2000, prejšnje naročilo pa 1000. Za prikaz uporabiva `JOIN postal_codes p ON p.code = o.delivery_postal_code`. Če popraviva ime pošte v šifrantu, popravek velja tudi za pretekla naročila. Zato obstoječih številk ne smeva prerazporediti drugim krajem.

**Zgodovina nakupa.** Naslov ob oddaji ter ime in cena kupljene kave so zgodovinski podatki. To pojasni namerno kopiranje vrednosti iz profila in kataloga. Če se Ana preseli ali cena naraste na 15 €, staro naročilo še vedno kaže prvotni naslov in 19,80 €. Skupni znesek izračunava iz postavk.

**Kaj preverja baza in kaj bo preverjal PHP?** Tuji ključ zagotavlja obstoj računa. Pri ustvarjanju profila bo moral PHP preveriti tudi vlogo `customer`. Podobno seznam dovoljenih stanj naročila sam ne prepreči prehoda iz `pending` neposredno v `reversed`. To pravilo bo del obdelave naročil.

## Pregled pred prvim uvozom

| Primer | Kaj že zagotavlja baza | Kaj ostane aplikaciji |
| --- | --- | --- |
| Prva registracija | Isti e-naslov se ne more ponoviti. Profil mora imeti obstoječi račun in pošto. | Kot uporabniško ime predlagava e-pošto. V eni transakciji ustvariva račun z vlogo `customer` in njegov profil. |
| Naslov iz drugega kraja | [Vzorčni podatki](../database/seed.sql) vsebujejo pet pošt. Za veljaven naslov s številko 8000 bi tuji ključ trenutno zavrnil vnos. | Pred širšo uporabo razširiva šifrant. Obrazec naj ponudi podprte pošte. |
| Administrator in potrdila | Indeks `one_admin` dovoli največ enega administratorja. Prstni odtis potrdila je enoličen. | Prvi račun je treba še ustvariti. Pri prijavi osebja preveriva tudi vlogo, aktivnost računa in preklic potrdila. |
| Oddaja naročila | Vsaka postavka se mora sklicevati na naročilo. Obratno baza dovoljuje naročilo brez postavk. | Pred oddajo zavrneva prazno košarico in preveriva, ali so kave še aktivne. |

Pri izvozu iz Workbencha s **Forward Engineer** pred izvedbo v ustvarjenem SQL preveriva še prisotnost `one_admin` in devetih pravil `CHECK`. Na diagramu teh pravil ne vidiva.

## Kaj je že preverjeno

Ob ponovitvi je vseh 17 testov uspelo. V dodatni testni transakciji je MySQL sprejel profil stranke za račun prodajalca, naročilo brez postavk in neposreden prehod iz `pending` v `reversed`. Transakcijo sem razveljavil. Pri implementaciji te primere vključiva v teste registracije, oddaje in obdelave naročil.

## Povezava po uvozu iz Workbencha

Po **Forward Engineer** v Workbenchu preveriva `SELECT COUNT(*) FROM zrno.coffees;`. Za prazen katalog izbereva shemo `zrno` in izvedeva [seed.sql](../database/seed.sql). Svež uvoz vsebuje 30 kav. Če so v bazi ostale še štiri stare vzorčne kave, jih bo skupaj 34.

V terminalu v korenu projekta zaženeva `bash database/setup.sh --existing --apache`. Skrbniško geslo zahteva odjemalec MySQL. Z njim ustvari lokalni račun `zrno_app` s pravicami za branje, dodajanje, spreminjanje in brisanje podatkov v `zrno`. Skripta shrani samo geslo novega računa. Možnost `--existing` preskoči ustvarjanje tabel in uvoz podatkov. Možnost `--apache` uporabniku `www-data` omogoči branje lokalnih nastavitev.

[DB.php](../web/model/DB.php) ob prvem klicu `DB::getInstance()` odpre povezavo PDO. Naslednji klici med isto PHP zahtevo uporabijo to povezavo. Skripta [check.php](../database/check.php) izpiše imena in cene aktivnih kav. Ta preizkus iz terminala lahko ponoviva z `php database/check.php`. Uvodna spletna stran trenutno še ne bere baze, zato njen uspešen prikaz sam ne potrdi povezave.

Model ima 10 tabel in 12 povezav. Nova povezava vodi od naročila do pošte dostave. V modelu je pod **SQL Scripts** priložena tudi datoteka `Omejitve.sql`. Vsebuje devet pravil `CHECK` in enolični indeks za največ enega administratorja. Ista pravila so že v [schema.sql](../database/schema.sql), zato jih ob neposrednem uvozu te datoteke ne dodajava še enkrat.

V prejšnjem preizkusu [sheme SQL](../database/schema.sql) in [vzorčnih podatkov](../database/seed.sql) na ločenem začasnem strežniku je uspelo vseh 17 preverjanj. Med drugim so bili zavrnjeni podvojena e-pošta, drugi administrator, neznana poštna številka in količina nič. Preverjen je bil tudi zgodovinski znesek 19,80 €. Trajna lokalna baza še ni bila ustvarjena v okviru tega koraka.
