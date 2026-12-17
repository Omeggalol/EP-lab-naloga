<?php $url = SELLER_URL . '/orders'; ?>
<?php if (isset($order)): ?>
    <section class="checkout order-detail">
        <a href="<?= escape($url) ?>">← Vsa naročila</a>
        <?php if (!empty($conflict)): ?>
            <p class="notice invalid" role="alert">Sprememba ni dovoljena. Preveri trenutno stanje naročila.</p>
        <?php endif; ?>
        <?php $title = 'Naročilo št. ' . $order['id']; ?>
        <?php require __DIR__ . '/../order-summary.php'; ?>
        <?php if (in_array($order['status'], ['pending', 'confirmed'], true)): ?>
            <form method="post" action="<?= escape($url) ?>/status?id=<?= $order['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= escape($token) ?>">
                <?php if ($order['status'] === 'pending'): ?>
                    <button class="negative" name="status" value="cancelled">Prekliči naročilo</button>
                    <button name="status" value="confirmed">Potrdi naročilo</button>
                <?php else: ?>
                    <button class="negative" name="status" value="reversed">Storniraj naročilo</button>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </section>
<?php else: ?>
    <div class="profile-heading">
        <h1>Naročila (<?= count($orders) ?>)</h1>
        <form action="<?= escape($url) ?>" method="get">
            <select name="status" aria-label="Stanje naročila">
                <option value="">Vsa stanja</option>
                <?php foreach (OrderDB::STATUSES as $key => $label): ?>
                    <option value="<?= $key ?>" <?= $key === $status ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Prikaži</button>
        </form>
    </div>
    <?php if (!$orders): ?>
        <div class="sales-empty">
            <svg width="40" height="40" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 9 16 3 28 9V23L16 29 4 23ZM4 9 16 15 28 9M16 15V29M10 6 22 12V18"/>
            </svg>
            <?php if ($status === ''): ?>
                <h2>Ni še naročil</h2>
                <p>Ko stranka odda naročilo, ga lahko tukaj pregledaš, potrdiš ali prekličeš.</p>
            <?php else: ?>
                <p>V izbranem stanju ni naročil. <a href="<?= escape($url) ?>">Prikaži vsa naročila</a></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <?php foreach ($orders as $row): ?>
        <a class="order-row" href="<?= escape($url) ?>?id=<?= $row['id'] ?>">
            <div>
                <b>Št. <?= $row['id'] ?> · <?= escape($row['delivery_name']) ?></b>
                <time datetime="<?= escape($row['created_at']) ?>"><?= date('j. n. Y, H:i', strtotime($row['created_at'])) ?></time>
            </div>
            <span class="order-status <?= escape($row['status']) ?>"><?= escape(OrderDB::STATUSES[$row['status']]) ?></span>
            <strong><?= price($row['total_eur']) ?></strong>
            <span aria-hidden="true">→</span>
        </a>
    <?php endforeach; ?>
<?php endif; ?>
