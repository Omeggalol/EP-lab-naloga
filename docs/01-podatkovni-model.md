# Zrno · 1. Zasnova baze v MySQL Workbenchu

V Workbenchu izberi **File → Open Model**, odpri [zrno.mwb](../database/zrno.mwb) in v razdelku **EER Diagrams** dvoklikni **Zrno**. Za ogled modela ne potrebuješ povezave s strežnikom. Za zdaj ostaneva pri risbi.

![Diagram Zrno z desetimi tabelami in enajstimi povezavami](zrno-ER.png)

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
| Katalog | `coffees` | En prodajni artikel, denimo Brazilija Santos, 250 g, 9,90 €. `active = 0` ga umakne iz ponudbe in ohrani zgodovino. |
| Nakup | `cart_items` | Količina ene kave v košarici ene stranke. Par `(customer_id, coffee_id)` je primarni ključ. |
| Nakup | `orders` | Eno oddano naročilo s kupcem, prejemnikom, naslovom, časom in stanjem. |
| Nakup | `order_items` | Ena vrsta kave v naročilu, njeno ime, cena na enoto in količina. Ključ je `(order_id, coffee_id)`. |
| Razširitev | `images` | Ena slika kave s potjo, opisom in položajem. Ista kava ima lahko več slik. |
| Razširitev | `ratings` | Ocena od 1 do 5. Par `(customer_id, coffee_id)` omogoča eno oceno posamezne stranke za posamezno kavo. |

## Od košarice do naročila

1. Ana izbere dve vrečki kave z ID 1. V `cart_items` dobiva eno vrstico s podatki `(7, 1, 2)`. Ko doda še eno vrečko iste kave, se količina spremeni na 3. Če jo odstrani, je količina spet 2.
2. Za predračun izračunava **2 × 9,90 € = 19,80 €**. Prodajalec tu še nima naročila za obdelavo.
3. Ko Ana potrdi nakup, bova v eni transakciji ustvarila naročilo v `orders`, zapisala njegove postavke v `order_items` in izpraznila njeno košarico. Ob napaki bova vse tri spremembe razveljavila.
4. Novo naročilo dobi stanje `pending`. Prodajalec ga lahko potrdi (`confirmed`) ali prekliče (`cancelled`). Stornira lahko samo potrjeno naročilo (`confirmed → reversed`).

**Zakaj ni tabele `carts`?** Predpostavljava eno trenutno košarico na račun. Vse vrstice z `customer_id = 7` sestavljajo Anino košarico. Enake podatke bosta lahko prebrala splet in Android. Prazna košarica pomeni nič vrstic.

## Kaj pojasniva na zagovoru

**Tretja normalna oblika.** Najin šifrant predpostavlja, da poštna številka določa ime pošte. V `customers` bi bil kraj tako odvisen od poštne številke. V ločeni tabeli ga hraniva enkrat. Pri sestavljenem ključu košarice je količina odvisna od obeh delov ključa, saj lahko različni kupci izberejo različne količine iste kave.

**Zgodovina nakupa.** Naslov ob oddaji ter ime in cena kupljene kave so zgodovinski podatki. To pojasni namerno kopiranje vrednosti iz profila in kataloga. Če se Ana preseli ali cena naraste na 15 €, staro naročilo še vedno kaže prvotni naslov in 19,80 €. Skupni znesek izračunava iz postavk.

**Kaj preverja baza in kaj bo preverjal PHP?** Tuji ključ zagotavlja obstoj računa. Pri ustvarjanju profila bo moral PHP preveriti tudi vlogo `customer`. Podobno seznam dovoljenih stanj naročila sam ne prepreči prehoda iz `pending` neposredno v `reversed`. To pravilo bo del obdelave naročil.

## Kaj je že preverjeno

Model sem ponovno odprl v Workbenchu in preveril 10 tabel, 11 povezav ter primarne in tuje ključe. V modelu je pod **SQL Scripts** priložena tudi datoteka `Omejitve.sql`. Vsebuje devet pravil `CHECK` in enolični indeks za največ enega administratorja. Ista pravila so že v [schema.sql](../database/schema.sql), zato jih ob neposrednem uvozu te datoteke ne dodajava še enkrat.

V prejšnjem preizkusu [sheme SQL](../database/schema.sql) in [vzorčnih podatkov](../database/seed.sql) na ločenem začasnem strežniku je uspelo vseh 17 preverjanj. Med drugim so bili zavrnjeni podvojena e-pošta, drugi administrator, neznana poštna številka in količina nič. Preverjen je bil tudi zgodovinski znesek 19,80 €. Trajna lokalna baza še ni bila ustvarjena v okviru tega koraka.
