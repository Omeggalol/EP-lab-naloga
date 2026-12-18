# Načrt dela

Cilj je trgovina Zrno s spletnim nakupom, upravljanjem kataloga in naročil ter Android aplikacijo. PHP MVC in PDO sledita slogu vaj, Android aplikacija pa uporablja PHP API in isto bazo MySQL.

Pri nadaljnjem delu na spletni trgovini uporabljava primer s knjigami iz `vaje/mvc (1).zip`. Za vsako funkcionalnost najprej izdelava osnovno različico, jo preizkusiva in v `docs/` zapiševa razlago za zagovor. Razširitve obravnavava posebej. [Primerjava kataloga z vajami](docs/02-katalog.md) kaže, kako so povezani krmilnik, model in pogled.

## Oseba A · trgovina in nakup

| Veja | Obseg |
| --- | --- |
| `feature/database` | Uskladitev sheme, vzorčne kave in povezava prek PDO |
| `feature/catalog` | Seznam in podrobnosti kav, iskanje in prikaz slik |
| `feature/auth` | Registracija, prijava, odjava in urejanje profila stranke |
| `feature/cart`, `feature/checkout` | Košarica, predračun, oddaja naročila in zgodovina |
| `feature/shop-api` | Strežniški API za prijavo, profil, košarico in naročila |
| `feature/captcha` | [Slikovna CAPTCHA ob registraciji](docs/14-captcha.md) in preizkus spletne trgovine ter API-ja |
| `feature/ratings` | [Ocenjevanje kav in prikaz povprečja](docs/18-ocene.md) |
| `feature/images` | [Dodajanje in zamenjava slik v prodajalčevem obrazcu](docs/19-slike.md) |

## Oseba B · upravljanje, strežnik in Android

| Veja | Obseg |
| --- | --- |
| `feature/apache`, `feature/certificates` | Apache, HTTPS in [prijava osebja z osebnimi certifikati](docs/15-potrdila.md) |
| `feature/admin` | [Upravljanje prodajalcev in profila administratorja](docs/16-administracija.md) |
| `feature/seller` | [Upravljanje strank in kav, aktivacija artiklov ter potrjevanje, preklic in storno naročil](docs/17-prodajalec.md) |
| `feature/catalog-api`, `feature/android` | Bralni API za katalog ter prikaz seznama in podrobnosti v Androidu |
| `feature/android-checkout` | Android prijava, profil, košarica, oddaja in zgodovina naročil |

## Skupni mejniki

1. Uskladita podatkovni model in pot od kataloga do oddaje naročila. Najprej povežita PHP z MySQL in objavita bralni API za katalog.
2. Vzporedno izdelajta spletni nakup in zaledje za osebje. Pri Androidu najprej povežita seznam in podrobnosti kave.
3. Po prvem delujočem nakupu na obeh odjemalcih dodajta izbrane razširitve. Predlog iz pogovora vključuje CAPTCHA, AJAX, več slik, iskanje z izključevanjem, ocene ter sinhronizacijo košarice.
4. Izvedita celoten scenarij od prijave kupca do obdelave naročila. Skupaj pripravita poročilo in zagovor.
