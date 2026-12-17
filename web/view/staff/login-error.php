<?php
$title = 'Prijava osebja';
$back = BASE_URL;
require __DIR__ . '/../shop/header.php';
?>
<section class="account">
    <h1>Prijava osebja</h1>
    <p class="notice invalid">Za prijavo potrebuješ veljavno osebno potrdilo aktivnega prodajalca ali administratorja.</p>
    <p>V brskalnik uvozi svoje osebno potrdilo PFX. Če si izbiro preskočil, zapri vsa zasebna okna in odpri to stran v novem zasebnem oknu.</p>
    <a href="<?= escape(LOGIN_URL) ?>">Nazaj na prijavo</a>
</section>
<?php require __DIR__ . '/../shop/footer.php'; ?>
