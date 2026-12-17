<?php if (isset($customer, $coffee)): ?>
    <form class="add-to-cart" action="<?= escape(CART_URL) ?>" method="post">
        <input type="hidden" name="csrf_token" value="<?= escape($customer['cart_token']) ?>">
        <input type="hidden" name="do" value="add_into_cart">
        <input type="hidden" name="id" value="<?= (int) $coffee['id'] ?>">
        <button type="submit" aria-label="V košarico – <?= escape($coffee['name']) ?>">V košarico</button>
    </form>
<?php endif; ?>
