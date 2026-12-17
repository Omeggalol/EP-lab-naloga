<?php
$title = 'Administracija';
require __DIR__ . '/../shop/header.php';
?>
<section class="staff">
    <div class="profile-heading">
        <h1>Administracija</h1>
    </div>
    <p><?= escape($admin['first_name'] . ' ' . $admin['last_name']) ?> · <?= escape($admin['email']) ?></p>
    <?php if ($saved): ?>
        <p class="notice valid" role="status"><?= escape($saved) ?></p>
    <?php endif; ?>
    <div class="profile-heading">
        <h2>Prodajalci (<?= count($sellers) ?>)</h2>
        <a class="add-seller" href="<?= escape(ADMIN_URL) ?>/sellers/add">Dodaj prodajalca</a>
    </div>
    <?php if (!$sellers): ?>
        <p>Trenutno ni prodajalcev. Za prvi račun pripravi prodajalčevo javno potrdilo (.crt).</p>
    <?php endif; ?>
    <?php foreach ($sellers as $seller): ?>
        <article class="seller-row">
            <div>
                <b><?= escape($seller['first_name'] . ' ' . $seller['last_name']) ?></b><br>
                <?= escape($seller['email']) ?>
            </div>
            <span class="order-status <?= $seller['active'] ? 'confirmed' : 'cancelled' ?>">
                <?= $seller['active'] ? 'Aktiven' : 'Neaktiven' ?>
            </span>
            <a href="<?= escape(ADMIN_URL) ?>/sellers/edit?id=<?= $seller['id'] ?>">Uredi</a>
            <form method="post" action="<?= escape(ADMIN_URL) ?>/sellers/status?id=<?= $seller['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= escape($token) ?>">
                <button name="active" value="<?= $seller['active'] ? '0' : '1' ?>">
                    <?= $seller['active'] ? 'Deaktiviraj' : 'Aktiviraj' ?>
                </button>
            </form>
        </article>
    <?php endforeach; ?>
</section>
<?php require __DIR__ . '/../shop/footer.php'; ?>
