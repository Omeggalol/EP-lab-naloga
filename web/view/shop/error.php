<?php
$title = 'Zahteva ni uspela';
require __DIR__ . '/header.php';
?>
<h1><?= escape($title) ?></h1>
<p class="notice invalid" role="alert"><?= escape($message) ?></p>
<a href="<?= escape(BASE_URL) ?>">Nazaj v katalog</a>
<?php require __DIR__ . '/footer.php'; ?>
