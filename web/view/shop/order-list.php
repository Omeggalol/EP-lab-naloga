<?php
if (!defined('ORDERS_URL') || !isset($customer)) {
    http_response_code(404);
    exit;
}

$title = 'Moja naročila';
$back = BASE_URL;
require __DIR__ . '/header.php';
?>
<section class="orders">
    <h1>Moja naročila</h1>
    <?php if (!$orders): ?>
        <p>Tu bodo prikazana tvoja naročila. <a href="<?= escape(BASE_URL) ?>">Oglej si ponudbo kav</a>.</p>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <a class="order-row" href="<?= escape(ORDERS_URL . '?id=' . $order['id']) ?>">
                <div>
                    <b>Naročilo št. <?= (int) $order['id'] ?></b>
                    <time datetime="<?= escape($order['created_at']) ?>">
                        <?= date('j. n. Y, H:i', strtotime($order['created_at'])) ?>
                    </time>
                </div>
                <span class="order-status <?= escape($order['status']) ?>"><?= escape(OrderDB::STATUSES[$order['status']]) ?></span>
                <strong><?= price($order['total_eur']) ?></strong>
                <span aria-hidden="true">→</span>
            </a>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/footer.php'; ?>
