<?php
if (!defined('PROFILE_URL') || !isset($customer)) {
    http_response_code(404);
    exit;
}

$title = 'Moj profil';
$back = BASE_URL;
require __DIR__ . '/header.php';
?>
<form class="account profile" action="<?= escape(PROFILE_URL) ?>" method="post">
    <input type="hidden" name="csrf_token" value="<?= escape($token) ?>">
    <div class="profile-heading">
        <h1>Moj profil</h1>
        <a href="<?= escape(PASSWORD_URL) ?>">Spremeni geslo</a>
    </div>
    <?php if ($errors): ?>
        <p class="notice invalid" role="alert"><?= escape($errors['form'] ?? 'Popravi označena polja.') ?></p>
    <?php elseif ($saved): ?>
        <p class="notice valid" role="status"><?= escape($saved) ?></p>
    <?php else: ?>
        <p>Če spremeniš e-poštni naslov, se naslednjič prijavi z novim naslovom.</p>
    <?php endif; ?>

    <?php require __DIR__ . '/customer-fields.php'; ?>

    <div class="profile-actions">
        <button type="submit">Shrani spremembe</button>
        <a href="<?= escape(BASE_URL) ?>">Prekliči</a>
    </div>
</form>
<?php require __DIR__ . '/footer.php'; ?>
