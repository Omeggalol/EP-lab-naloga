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
    <?php require __DIR__ . '/../order-summary.php'; ?>
</section>
<?php require __DIR__ . '/footer.php'; ?>
