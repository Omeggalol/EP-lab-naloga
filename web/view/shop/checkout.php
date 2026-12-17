<?php
if (!defined('CHECKOUT_URL') || !isset($customer)) {
    http_response_code(404);
    exit;
}

$title = 'Predračun';
$back = BASE_URL;
require __DIR__ . '/header.php';
?>
<section class="checkout">
    <h1>Predračun</h1>
    <?php if ($error): ?>
        <p class="notice invalid" role="alert"><?= escape($error) ?></p>
    <?php endif; ?>

    <h2>Naslov za dostavo</h2>
    <p>
        <?= escape($delivery['delivery_name']) ?><br>
        <?= escape($delivery['delivery_street']) ?> <?= escape($delivery['delivery_house_number']) ?><br>
        <?= escape($delivery['delivery_postal_code']) ?> <?= escape($delivery['delivery_city']) ?>
    </p>
    <a href="<?= escape(PROFILE_URL) ?>">Uredi naslov v profilu</a>

    <h2>Izbrane kave</h2>
    <?php foreach ($items as $item): ?>
        <div class="checkout-item">
            <div>
                <?= escape($item['name']) ?> · <?= weight($item['weight_grams']) ?>
                <span><?= (int) $item['quantity'] ?> × <?= price($item['price_eur']) ?></span>
            </div>
            <b><?= price($item['subtotal_cents'] / 100) ?></b>
        </div>
    <?php endforeach; ?>
    <strong>Skupaj <?= price($totalCents / 100) ?></strong>

    <form method="post" action="<?= escape(CHECKOUT_URL) ?>">
        <input type="hidden" name="csrf_token" value="<?= escape($token) ?>">
        <a href="<?= escape(CART_URL) ?>">Nazaj v košarico</a>
        <button type="submit">Potrdi naročilo</button>
    </form>
</section>
<?php require __DIR__ . '/footer.php'; ?>
