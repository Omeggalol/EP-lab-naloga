<?php
if (!defined('CART_URL') || !isset($customer)) {
    http_response_code(404);
    exit;
}

$title = 'Košarica';
$back = BASE_URL;
require __DIR__ . '/header.php';
?>
<section class="cart">
    <h1>Košarica</h1>
    <?php if ($error): ?>
        <p class="notice invalid" role="alert"><?= escape($error) ?></p>
    <?php elseif ($notice): ?>
        <p class="notice valid" role="status"><?= escape($notice) ?></p>
    <?php endif; ?>

    <?php if (!$items): ?>
        <p>Košarica je prazna. <a href="<?= escape(BASE_URL) ?>">Oglej si ponudbo kav</a>.</p>
    <?php else: ?>
        <?php foreach ($items as $item): ?>
            <article class="cart-item">
                <div class="pack">
                    <?php if (photo($item['path'] ?? '')): ?>
                        <img src="<?= escape(BASE_URL . $item['path']) ?>" alt="">
                    <?php else: ?>
                        <div class="placeholder"></div>
                    <?php endif; ?>
                </div>
                <div>
                    <h2>
                        <?php if ($item['active']): ?>
                            <a href="<?= escape(BASE_URL . '?coffee=' . rawurlencode($item['slug'])) ?>"><?= escape($item['name']) ?></a>
                        <?php else: ?>
                            <?= escape($item['name']) ?>
                        <?php endif; ?>
                    </h2>
                    <?php if ($item['active']): ?>
                        <span><?= weight($item['weight_grams']) ?> · <?= price($item['price_cents'] / 100) ?> na kos</span>
                    <?php else: ?>
                        <span>Ni več v ponudbi. Kava je izvzeta iz seštevka.</span>
                    <?php endif; ?>
                </div>
                <form action="<?= escape(CART_URL) ?>" method="post">
                    <input type="hidden" name="csrf_token" value="<?= escape($customer['cart_token']) ?>">
                    <input type="hidden" name="id" value="<?= (int) $item['coffee_id'] ?>">
                    <?php if ($item['active']): ?>
                        <input type="number" name="quantity" value="<?= (int) $item['quantity'] ?>"
                               min="1" max="<?= CartDB::MAX_QUANTITY ?>" required
                               aria-label="Količina – <?= escape($item['name']) ?>">
                        <button type="submit" name="do" value="update_cart">Posodobi</button>
                    <?php endif; ?>
                    <button class="remove" type="submit" name="do" value="remove_from_cart" formnovalidate
                            aria-label="Odstrani – <?= escape($item['name']) ?>">Odstrani</button>
                </form>
                <strong><?= $item['active'] ? price($item['subtotal_cents'] / 100) : '–' ?></strong>
            </article>
        <?php endforeach; ?>
        <div class="cart-summary">
            <form action="<?= escape(CART_URL) ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?= escape($customer['cart_token']) ?>">
                <button class="remove" type="submit" name="do" value="purge_cart">Izprazni košarico</button>
            </form>
            <strong>Skupaj <?= price($totalCents / 100) ?></strong>
        </div>
        <?php if ($canCheckout): ?>
            <form class="cart-checkout" method="get" action="<?= escape(CHECKOUT_URL) ?>">
                <button type="submit">Zaključi nakup</button>
            </form>
        <?php else: ?>
            <p class="notice invalid">Pred zaključkom nakupa odstrani kave, ki niso več v ponudbi.</p>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/footer.php'; ?>
