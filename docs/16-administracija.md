# Administracija trgovine

Administrator ureja svoje ime, priimek in e-poštni naslov. Prodajalce lahko dodaja, ureja, deaktivira in ponovno aktivira. Za prijavo obeh vlog velja [preverjanje osebnega potrdila](15-potrdila.md).

## Preizkus na zrno.local

1. Odpri [Administracijo](https://zrno.local/index.php/admin) s potrdilom **Zrno Administrator**. Na vrhu vidiš svoje podatke, pod njimi seznam prodajalcev.
2. Klikni **Uredi moj profil**, spremeni ime in shrani. Preveri izpis na vrhu strani. Prijava je vezana na potrdilo, zato tudi po spremembi e-pošte ostane enaka.
3. Klikni **Dodaj prodajalca**. Za lokalni preizkus vpiši npr. Maja Novak in `maja@example.test`. Izberi javno potrdilo [zrno-uporabnik1.crt](../infra/apache/certs/zrno-uporabnik1.crt). Uporabi ga le za en testni račun. Zasebna datoteka PFX ostane pri prodajalcu.
4. Odpri [stran prodajalca](https://zrno.local/index.php/seller) s potrdilom **Uporabnik1**. Če Firefox že uporablja administratorsko potrdilo, bo odgovor 403. Za neodvisno povezavo lahko iz korena projekta izvedeš spodnji ukaz. Geslo za uvoz vpiši v terminal, ko ga curl zahteva.

```sh
curl -i --cacert infra/apache/zrno-ca.crt --cert-type P12 \
  --cert infra/apache/certs/zrno-uporabnik1.pfx https://zrno.local/index.php/seller
```

5. V administraciji klikni **Deaktiviraj**. Ponovi ukaz. Odgovor mora biti 403. Klikni **Aktiviraj** in preveri, da je odgovor spet 200.
6. Z **Uredi** popravi priimek prodajalca in pusti potrdilo prazno. Ob ponovitvi ukaza vidiš novi priimek. Zamenjavo potrdila preizkusi le z novim potrdilom, ker s tem v trgovini trajno prekličeš prejšnje.

## Kako je koda povezana

Tako kot pri knjigah iz vaj imamo seznam in obrazec. Za dodajanje je obrazec prazen, pri urejanju ga napolnimo s podatki iz baze.

| Pot za `index.php/` | Kaj naredi GET | Kaj naredi POST |
| --- | --- | --- |
| `admin` | Prikaže profil in seznam prodajalcev | Ni dovoljen |
| `admin/profile` | Prikaže lastne podatke | Posodobi račun iz preverjenega potrdila |
| `admin/sellers/add` | Pokaže prazen obrazec | Ustvari prodajalca in poveže potrdilo |
| `admin/sellers/edit?id=7` | Prebere prodajalca 7 | Posodobi njegove podatke in po želji zamenja potrdilo |
| `admin/sellers/status?id=7` | Ni dovoljen | Nastavi `active` na 0 ali 1 |

[Usmerjevalnik](../web/public/index.php) preveri metodo in HTTPS. [AdminController](../web/controller/staff/AdminController.php) za vsako zahtevo preveri administratorjevo potrdilo, pri POST pa še žeton CSRF. Ločena seja `ZRNOADMIN` hrani žeton in kratko obvestilo po uspešnem shranjevanju. Sam piškotek ne omogoča dostopa.

[Obrazec](../web/view/staff/admin-form.php) in [seznam](../web/view/staff/admin.php) uporabljata skupno glavo in nogo trgovine. [Preverjanje osebnih podatkov](../web/service/PersonalData.php) je skupno strankam in osebju. Vlogo določi strežnik. Ob napaki obrazec ohrani vpisano besedilo, datoteko pa je treba ponovno izbrati. Po uspešnem POST krmilnik preusmeri brskalnik na seznam s statusom 303. Osvežitev strani tako ne ponovi shranjevanja.

[AdminDB](../web/model/AdminDB.php) izvaja pripravljene poizvedbe PDO. Pri urejanju prodajalca preveri tudi `role = 'seller'`. Spremenjen ID v naslovu zato ne omogoči urejanja stranke ali administratorja.

## Za zagovor

**Kaj shranimo ob dodajanju?** PHP preveri javno potrdilo PEM z lokalno CA in izračuna odtis SHA-256. V eni transakciji nastaneta vrstici v `users` in `certificates`. Če je odtis že zaseden, se razveljavi tudi vstavljanje uporabnika. Ker shema zahteva geslo, ustvarimo zgoščeno vrednost naključnega gesla in geslo zavržemo.

**Kako se razlikujeta deaktivacija in preklic?** Deaktivacija spremeni `users.active` in jo lahko razveljavimo. Zamenjava potrdila označi staro vrstico z `revoked_at` in doda nov odtis. Staro potrdilo tudi po ponovni aktivaciji ne velja več. Če vpis novega odtisa spodleti, transakcija ohrani stare podatke in veljavnost prejšnjega potrdila.

Celoten postopek preveri `bash tests/database.sh --all` na začasnem Apacheju in MySQL z ločenimi testnimi potrdili.
