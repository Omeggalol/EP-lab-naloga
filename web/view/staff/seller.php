<?php
$title = $seller === null ? 'Dostop zavrnjen' : 'Prodajalec';
$back = BASE_URL;
require __DIR__ . '/../shop/header.php';
?>
<?php if ($seller === null): ?>
    <h1>Dostop zavrnjen</h1>
    <p>Za dostop potrebuješ veljavno osebno potrdilo aktivnega prodajalca.</p>
<?php else: ?>
    <section class="sales staff">
        <?php require __DIR__ . '/seller-nav.php'; ?>
        <?php if ($section === 'orders'): ?>
            <?php require __DIR__ . '/seller-orders.php'; ?>
        <?php else: ?>
            <?php $customers = $section === 'customers'; $url = SELLER_URL . '/' . $section; ?>
            <div class="profile-heading">
                <h1><?= $customers ? 'Stranke' : 'Kave' ?> (<?= count($records) ?>)</h1>
                <a class="add-seller" href="<?= escape($url) ?>/add"><?= $customers ? 'Dodaj stranko' : 'Dodaj kavo' ?></a>
            </div>
            <?php if (!$records): ?>
                <p class="sales-empty"><?= $customers ? 'V trgovini še ni registriranih strank.' : 'V katalogu še ni kav.' ?></p>
            <?php endif; ?>
            <?php foreach ($records as $record): ?>
                <article class="seller-row">
                    <div>
                        <?php if ($customers): ?>
                            <b><?= escape($record['first_name'] . ' ' . $record['last_name']) ?></b><br>
                            <?= escape($record['email']) ?>
                        <?php else: ?>
                            <b><?= escape($record['name']) ?></b><br>
                            <?= escape($record['origin']) ?> · <?= weight($record['weight_grams']) ?> · <?= price($record['price_eur']) ?>
                        <?php endif; ?>
                    </div>
                    <span class="order-status <?= $record['active'] ? 'confirmed' : 'cancelled' ?>">
                        <?= $record['active'] ? 'Aktivna' : 'Neaktivna' ?>
                    </span>
                    <a href="<?= escape($url) ?>/edit?id=<?= $record['id'] ?>">Uredi</a>
                    <form method="post" action="<?= escape($url) ?>/status?id=<?= $record['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= escape($token) ?>">
                        <button name="active" value="<?= $record['active'] ? '0' : '1' ?>">
                            <?= $record['active'] ? 'Deaktiviraj' : 'Aktiviraj' ?>
                        </button>
                    </form>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/../shop/footer.php'; ?>
