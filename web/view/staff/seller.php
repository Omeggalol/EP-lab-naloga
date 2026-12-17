<?php
$title = $seller === null ? 'Dostop zavrnjen' : 'Prodajalec';
$back = BASE_URL;
require __DIR__ . '/../shop/header.php';
?>
<h1><?= escape($title) ?></h1>
<?php if ($seller === null): ?>
    <p>Za dostop potrebuješ veljavno osebno potrdilo aktivnega prodajalca.</p>
<?php else: ?>
    <p>Prijava z osebnim potrdilom je uspela.</p>
    <p><?= escape($seller['first_name'] . ' ' . $seller['last_name']) ?>
        (<?= escape($seller['email']) ?>)</p>
<?php endif; ?>
<?php require __DIR__ . '/../shop/footer.php'; ?>
