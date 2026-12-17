<?php
$title = $admin === null ? 'Dostop zavrnjen' : 'Administracija';
$back = BASE_URL;
require __DIR__ . '/../shop/header.php';
?>
<h1><?= escape($title) ?></h1>
<?php if ($admin === null): ?>
    <p>Za dostop potrebuješ veljavno osebno potrdilo aktivnega administratorja.</p>
<?php else: ?>
    <p>Prijava z osebnim potrdilom je uspela.</p>
    <p>Administrator · <?= escape($admin['first_name'] . ' ' . $admin['last_name']) ?>
        (<?= escape($admin['email']) ?>)</p>
<?php endif; ?>
<?php require __DIR__ . '/../shop/footer.php'; ?>
