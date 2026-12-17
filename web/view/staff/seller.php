<?php
$title = $profile ? 'Moj profil' : 'Prodajalec';
require __DIR__ . '/../shop/header.php';
?>
<h1><?= escape($title) ?></h1>
<p>Prijava z osebnim potrdilom je uspela.</p>
<p><?= escape($seller['first_name'] . ' ' . $seller['last_name']) ?>
    (<?= escape($seller['email']) ?>)</p>
<?php require __DIR__ . '/../shop/footer.php'; ?>
