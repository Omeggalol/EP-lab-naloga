# Prodajalec

Na [strani za prijavo](https://zrno.local/index.php/login) vnesi e-pošto in geslo prodajalca ter izberi njegovo osebno potrdilo. Geslo lahko spremeniš v **Profil → Spremeni geslo**. Za lokalni preizkus uporabi potrdilo **Uporabnik1**, ki ga je [administrator povezal s prodajalcem](16-administracija.md). Firefox lahko ohrani že izbrano potrdilo do konca seje. Za sočasno delo z obema vlogama uporabi dva ločena profila brskalnika.

## Preizkus od stranke do naročila

1. V [Strankah](https://zrno.local/index.php/seller/customers) dodaj testno stranko z izmišljenimi podatki. Geslo vpišeš ob ustvarjanju. Pri urejanju se ohrani, stranka ga lahko spremeni sama. Če je seznam pošt prazen, preveri tabelo `postal_codes` in prvi INSERT v [vzorčnih podatkih](../database/seed.sql).
2. V [Kavah](https://zrno.local/index.php/seller/coffees) dodaj kavo. Za ceno lahko vpišeš 9,90 ali 9.90. Povezava do kave nastane iz imena in teže. Pri urejanju ostane enaka. V istem obrazcu lahko [dodaš več slik ali zamenjaš posamezno sliko](19-slike.md). Kava brez slik ima v katalogu oznako »Simbolična slika«.
3. V drugem oknu se prijavi kot stranka z e-pošto in geslom. Dodaj kavo v košarico, preglej predračun in oddaj naročilo.
4. Kot prodajalec odpri [Naročila](https://zrno.local/index.php/seller). Najprej so prikazana oddana naročila. Klikni vrstico in preveri naslov, količine ter znesek. Potrdi naročilo. Kot stranka osveži **Moja naročila** in preveri novo stanje.
5. Potrjeno naročilo lahko storniraš. Preklic preizkusi na drugem, še nepotrjenem naročilu. Za preizkus sočasnega dela isto oddano naročilo odpri v dveh zavihkih. V prvem ga potrdi, v drugem poskusi preklic. Pri drugem kliku moraš videti opozorilo in dejansko stanje.
6. Deaktiviraj kavo in preveri, da je ni več v javnem katalogu. Podrobnosti starih naročil še vedno vsebujejo ime in ceno ob nakupu. Deaktivacija stranke onemogoči dostop do njenega računa ob naslednji zahtevi. Obe spremembi lahko razveljaviš z **Aktiviraj**.
7. V zgornji pasici klikni **Profil**. Spremeniš lahko ime, priimek in e-pošto. Potrdilo ostane povezano z istim ID-jem.

## Pravila za naročila

| Trenutno stanje | Dejanje | Novo stanje |
| --- | --- | --- |
| Oddano | Potrdi | Potrjeno |
| Oddano | Prekliči | Preklicano |
| Potrjeno | Storniraj | Stornirano |

Preklicano in stornirano sta končni stanji. Storno v tej vaji pomeni spremembo stanja v bazi. Trgovina ne izvaja bančnih vračil.

## Kako razložiti kodo na zagovoru

- [index.php](../web/public/index.php) za vsako pot določi dovoljene metode. GET prikaže stran, spremembe se izvedejo s POST prek HTTPS.
- [SellerController](../web/controller/staff/SellerController.php) preveri vlogo in žeton CSRF. Prodajalčevo identiteto dobi iz preverjenega potrdila. Pri strankah uporabi ista pravila kot spletna registracija. Ob uspehu sledi preusmeritev 303, da osvežitev strani ne ponovi spremembe.
- [SellerDB](../web/model/SellerDB.php) s pripravljenimi poizvedbami bere tudi neaktivne zapise. Poizvedbe za stranke omeji na vlogo `customer`. Prodajalec ne more z zamenjavo ID-ja deaktivirati administratorja.
- [Seznam](../web/view/staff/seller.php) in [obrazec](../web/view/staff/seller-form.php) sledita primeru s knjigami iz vaj. Pri dodajanju je obrazec prazen, pri urejanju se napolni iz baze. Prodajalec in stranka uporabljata skupen [povzetek naročila](../web/view/order-summary.php).

**Zakaj je prejšnje stanje tudi v SQL?** Med prikazom strani in klikom lahko drug prodajalec že obdela naročilo. Pri potrditvi se tako izvede naslednja poizvedba s parametri za izbrano naročilo in dovoljeni stanji.

```sql
UPDATE orders SET status = :status
WHERE id = :id AND status = :previous
```

Če se ni spremenila nobena vrstica, vrnemo HTTP 409 in ponovno preberemo naročilo. Tako prva veljavna odločitev ostane v bazi.

Samodejni preizkus `bash tests/database.sh --all` na ločenih instancah MySQL in Apache preveri tudi učinke prodajalčevih sprememb v trgovini in API-ju.
