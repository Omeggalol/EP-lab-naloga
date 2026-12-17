<?php
if (!defined('ORDERS_URL') || !isset($customer)) {
    http_response_code(404);
    exit;
}

$title = 'Naročilo št. ' . $order['id'];
$back = BASE_URL;
require __DIR__ . '/header.php';
?>
<section class="checkout order-detail">
    <a href="<?= escape(ORDERS_URL) ?>">← Vsa moja naročila</a>
    <h1><?= escape($title) ?></h1>
    <div class="order-info">
        <time datetime="<?= escape($order['created_at']) ?>">
            <?= date('j. n. Y, H:i', strtotime($order['created_at'])) ?>
        </time>
        <span class="order-status <?= escape($order['status']) ?>"><?= escape(OrderDB::STATUSES[$order['status']]) ?></span>
    </div>

    <h2>Naslov za dostavo</h2>
    <p>
        <?= escape($order['delivery_name']) ?><br>
        <?= escape($order['delivery_street']) ?> <?= escape($order['delivery_house_number']) ?><br>
        <?= escape($order['delivery_postal_code']) ?> <?= escape($order['delivery_city']) ?>
    </p>

    <h2>Naročene kave</h2>
    <?php foreach ($order['items'] as $item): ?>
        <div class="checkout-item">
            <div>
                <?= escape($item['coffee_name']) ?>
                <span><?= (int) $item['quantity'] ?> × <?= price($item['unit_price_eur']) ?></span>
            </div>
            <b><?= price($item['subtotal_cents'] / 100) ?></b>
        </div>
    <?php endforeach; ?>
    <strong>Skupaj <?= price($order['total_cents'] / 100) ?></strong>
</section>
<?php require __DIR__ . '/footer.php'; ?>
