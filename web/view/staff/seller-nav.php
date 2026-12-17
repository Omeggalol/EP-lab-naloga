<div class="seller-heading">
    <div>
        <span>Prodajalec</span>
        <b><?= escape($seller['first_name'] . ' ' . $seller['last_name']) ?></b>
    </div>
    <a href="<?= escape(SELLER_URL) ?>/profile"><?= escape($seller['email']) ?> · Moj profil</a>
</div>
<nav class="seller-nav" aria-label="Prodaja">
    <?php foreach (['orders' => 'Naročila', 'customers' => 'Stranke', 'coffees' => 'Kave'] as $key => $label): ?>
        <a href="<?= escape(SELLER_URL . '/' . $key) ?>" <?= $section === $key ? 'aria-current="page"' : '' ?>><?= $label ?></a>
    <?php endforeach; ?>
</nav>
<?php if ($saved): ?>
    <p class="notice valid" role="status"><?= escape($saved) ?></p>
<?php endif; ?>
