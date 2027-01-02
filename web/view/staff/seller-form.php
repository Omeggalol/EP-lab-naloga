<?php
$title = match ($section) {
    'profile' => 'Moj profil',
    'customers' => $id ? 'Uredi stranko' : 'Dodaj stranko',
    'coffees' => $id ? 'Uredi kavo' : 'Dodaj kavo'
};
$list = SELLER_URL . '/' . $section;
$action = $list;
if ($section !== 'profile') {
    $action .= $id ? '/edit?id=' . $id : '/add';
}
$back = BASE_URL;
require __DIR__ . '/../shop/header.php';
?>
<section class="sales staff">
    <?php require __DIR__ . '/seller-nav.php'; ?>
    <form class="account" action="<?= escape($action) ?>" method="post"
          <?= $section === 'coffees' ? 'enctype="multipart/form-data"' : '' ?>>
        <h1><?= escape($title) ?></h1>
        <input type="hidden" name="csrf_token" value="<?= escape($token) ?>">
        <?php if ($errors): ?>
            <p class="notice invalid" role="alert">Popravi označena polja.</p>
        <?php endif; ?>
        <?php if ($section === 'customers'): ?>
            <?php require __DIR__ . '/../shop/customer-fields.php'; ?>
            <?php if (!$id): ?>
                <?php require __DIR__ . '/../password-fields.php'; ?>
            <?php endif; ?>
        <?php elseif ($section === 'coffees'): ?>
            <?php require __DIR__ . '/coffee-fields.php'; ?>
        <?php else: ?>
            <?php require __DIR__ . '/../personal-fields.php'; ?>
            <a href="<?= escape(SELLER_URL) ?>/profile/password">Spremeni geslo</a>
        <?php endif; ?>
        <div class="profile-actions">
            <button type="submit"><?= $id ? 'Shrani spremembe' : escape($title) ?></button>
            <a href="<?= escape($section === 'profile' ? SELLER_URL : $list) ?>">Prekliči</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../shop/footer.php'; ?>
