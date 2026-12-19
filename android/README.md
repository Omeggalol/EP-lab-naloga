# Android aplikacija Zrno

Android aplikacija je del seminarske naloge pri predmetu
Elektronsko poslovanje. Namenjena je strankam spletne trgovine s kavo.

## Zagon aplikacije

1. Na virtualki zaženi Apache in MySQL ter preveri HTTPS po [navodilih za Apache](../README.md#apache-za-zrnolocal).
2. V Android Studiu odpri mapo `android/`. Zaženi konfiguracijo `app` na emulatorju ali napravi z Androidom 9 ali novejšim.
3. Brez prijave odpri katalog. Za košarico, profil in naročila uporabi testni račun stranke, opisan v [navodilih za prijavo](../docs/04-prijava.md).

Aplikacija uporablja `https://zrno.local/api/`. Preslikava v [CoffeeApi.kt](app/src/main/java/si/zrno/app/CoffeeApi.kt) usmeri zahteve na `192.168.56.101`, zato mora naprava doseči ta naslov. Če je naslov virtualke drugačen, posodobi preslikavo v tem odjemalcu. Nastavitev [network_security_config.xml](app/src/main/res/xml/network_security_config.xml) za domeno `zrno.local` zaupa javnemu potrdilu CA Zrna.

Za razlago datotek, povezavo z vajami in ročni preizkus glej [ZASNOVA.md](ZASNOVA.md). Gradnjo in enotne teste zaženeš iz mape `android/` z ukazom `.\gradlew.bat :app:assembleDebug :app:testDebugUnitTest`.

## Tehnologije

- Kotlin
- XML Views
- Minimum SDK 28 (Android 9.0)
- Obstoječi PHP REST API in podatkovna baza MySQL

## Način razvoja

- Pri implementaciji se opiraj na primere in gradivo v mapi `../vaje/`,
  predvsem na gradivo za Android in primeri (npr. `Kalkulator.zip`).
- Pred implementacijo preglej obstoječe primere z vaj.
- Uporabljaj preprosto in razumljivo programsko kodo, primerno
  za študentsko seminarsko nalogo in zagovor.
- Uporabljaj XML za uporabniški vmesnik.
- Izogibaj se nepotrebnim knjižnicam, kompleksnim arhitekturam
  in abstrakcijam.
- Spremenljivke, metode in razrede poimenuj razumljivo.
- Pri zahtevnejših delih dodaj kratke komentarje v slovenščini.
- Vsako funkcionalnost implementiraj in preizkusi postopoma.
- Uporabniški vmesnik naj bo v slovenščini.
- Uporabi barve in vizualni slog obstoječe spletne trgovine Zrno.

## Povezava s strežnikom

Spletni strežnik Apache, PHP in MySQL delujejo na Ubuntu virtualki.
Android Studio in emulator delujeta na Windowsu.

- Vse podatke pridobivaj prek obstoječega REST API-ja.
- Uporabljaj HTTPS in pravilno preverjanje certifikatov.
- Naslov strežnika nastavi na enem skupnem mestu.
- Uporabljaj sejni piškotek in žetone, ki jih vrne PHP API.
- Pri napakah prikaži razumljivo sporočilo uporabniku.
- Omrežne zahteve izvajaj zunaj glavne niti.
- Podatkovna baza MySQL je skupna spletni in Android aplikaciji.

Poti in polja opisuje [pogodba API](../docs/API.md).

Pred implementacijo posamezne funkcionalnosti preglej pripadajočo
dokumentacijo v mapi `../docs/` in obstoječo implementacijo PHP.

## Vrstni red implementacije

### 1. Katalog

- Prikaz seznama aktivnih kav.
- Prikaz podrobnosti izbrane kave.
- Prikaz slik, opisa, cene in ostalih podatkov.

### 2. A1 – Prijava in odjava

- Prijava z e-poštnim naslovom in geslom.
- Ohranjanje uporabniške seje.
- Odjava uporabnika.

### 3. A2 – Profil

- Prikaz in urejanje osebnih podatkov.
- Sprememba gesla.

### 4. A4 – Nakup

- Dodajanje artiklov v košarico.
- Spreminjanje količin.
- Odstranjevanje artiklov.
- Prikaz skupnega zneska.
- Pregled predračuna in potrditev naročila.

### 5. A5 – Sinhronizacija

- Skupna košarica spletne in Android aplikacije.
- Osveževanje podatkov s strežnika.

### 6. A6 – Naročila

- Prikaz zgodovine naročil.
- Prikaz podrobnosti naročila.
- Prikaz trenutnega stanja naročila.

## Git

Razvoj poteka na veji feature/android.
Vsako večjo zaključeno funkcionalnost shrani v ločen commit.

## Zagovor

Po zaključku posamezne funkcionalnosti razloži:

- Katere datoteke so bile ustvarjene.
- Kako deluje implementacija.
- Na kateri primer z vaj se opira.
- Kako poteka komunikacija s strežnikom.
- Kako lahko funkcionalnost samostojno preizkusim.

Cilj je delujoča, preprosta aplikacija, pri kateri razumem
celotno izvorno kodo in jo znam samostojno zagovarjati.
