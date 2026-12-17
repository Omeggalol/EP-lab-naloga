# 14 · CAPTCHA pri registraciji (V1)

Na [registraciji](03-registracija.md) prepišeš pet številk s slike. Če jih težko razbereš, klikni **Nova slika**. Rešitev lahko začne tudi z ničlo.

## Kako deluje

1. Ob prikazu obrazca [CustomerController](../web/controller/shop/CustomerController.php) pokliče [Captcha::issue()](../web/service/Captcha.php). PHP z `random_int()` izbere število in ga z `sprintf('%05d', ...)` dopolni na pet mest. V sejo shrani rešitev in čas poteka pod naključno oznako.
2. PHP vsako števko nariše iz mreže 5 × 7. Malo spremeni položaj in naklon ter doda pike. Sliko PNG stisne z razširitvijo `zlib`. [Pogled](../web/view/shop/register.php) dobi sliko in oznako `captcha_id`. Rešitve v besedilu HTML ni.
3. Ob oddaji PHP najprej preveri žeton CSRF. Ta poveže obrazec z uporabnikovo sejo. CAPTCHA ima svojo nalogo, saj mora obiskovalec razbrati sliko. `Captcha::verify()` preveri oznako, rok in vneseni niz. Poskus porabi tudi ob napačni kodi ali napaki v drugem polju.
4. Ob napačni ali pretečeni kodi se vrne HTTP 422 in nova slika. Ponovno vpiši obe gesli in novo kodo. Šele ko so vsi podatki veljavni, krmilnik pokliče `CustomerDB::insert()`. Shema MySQL ostane enaka.

**Izbira za vajo.** Slika velja deset minut. Seja hrani največ pet zadnjih slik, da lahko registracijo odpreš v več zavihkih. Uspešna registracija ali prijava počisti vse preostale slike te seje.

## Kaj se zgodi ob kliku na »Nova slika«

[JavaScript](../web/public/assets/js/captcha.js) pošlje samo žeton CSRF, oznako slike in `refresh_captcha=1`. Zamenja skupino polj s sliko in nastavi kazalec v prazno polje. Ostali vnosi, vključno z gesloma, ostanejo v brskalniku. Brez JavaScripta gumb odda celoten obrazec prek HTTPS. Strežnik vrne novo sliko in ohrani osebne podatke, obe gesli pa moraš znova vpisati.

## Kako preveriš sam

1. V dveh zavihkih odpri registracijo. V prvem izpolni polja in dvakrat klikni **Nova slika**. Podatki morajo ostati vpisani, druga slika v drugem zavihku mora še vedno veljati.
2. Vnesi napačnih pet številk in oddaj obrazec. Pričakuj opozorilo ob polju in novo sliko. Račun še ne obstaja.
3. Ponovno vpiši obe gesli in pravilno kodo. Po potrditvi se prijavi z ustvarjenim računom. Za preizkus brez trajnega računa uporabi [samodejne teste](PREIZKUSI-2026-12-17.md).

**Omejitev.** To je preprosta lokalna slikovna CAPTCHA za vajo. Deluje brez zunanjega ponudnika in ključev. Nima zvočne možnosti za uporabnike, ki slike ne morejo prebrati. Sama ne more preprečiti vseh avtomatiziranih prijav novih računov.
