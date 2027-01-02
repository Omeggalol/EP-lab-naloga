<?php
if (!defined('PASSWORD_URL') || (!isset($customer) && !isset($profileUrl))) {
    http_response_code(404);
    exit;
}

$profileUrl ??= PROFILE_URL;
$title = 'Spremeni geslo';
$back = BASE_URL;
require __DIR__ . '/header.php';
?>
<form class="account password" action="<?= escape($profileUrl . '/password') ?>" method="post">
    <input type="hidden" name="csrf_token" value="<?= escape($token) ?>">
    <h1>Spremeni geslo</h1>
    <?php if ($errors): ?>
        <p class="notice invalid" role="alert"><?= escape($errors['form'] ?? 'Popravi označena polja in znova vpiši gesla.') ?></p>
    <?php endif; ?>

    <label>Trenutno geslo
        <input type="password" name="current_password" autocomplete="current-password" required>
        <small><?= escape($errors['current_password'] ?? '') ?></small>
    </label>
    <label>Novo geslo (vsaj 8 znakov)
        <input type="password" name="password" autocomplete="new-password" minlength="8" required>
        <small><?= escape($errors['password'] ?? '') ?></small>
    </label>
    <label>Ponovi novo geslo
        <input type="password" name="password_confirmation" autocomplete="new-password" required>
        <small><?= escape($errors['password_confirmation'] ?? '') ?></small>
    </label>
    <div class="profile-actions">
        <button type="submit">Shrani novo geslo</button>
        <a href="<?= escape($profileUrl) ?>">Prekliči</a>
    </div>
</form>
<?php require __DIR__ . '/footer.php'; ?>
