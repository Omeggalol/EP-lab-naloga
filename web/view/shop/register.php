<?php
// Obrazec se odpre prek index.php, ki preveri HTTPS in pokliče krmilnik.
if (!defined('REGISTER_URL')) {
    http_response_code(404);
    exit;
}

$title = 'Registracija';
$back = BASE_URL;
require __DIR__ . '/header.php';
?>
<form class="account registration" action="<?= escape(REGISTER_URL) ?>" method="post">
    <input type="hidden" name="csrf_token" value="<?= escape($token) ?>">
    <h1>Registracija</h1>
    <?php if ($errors): ?>
        <p class="notice invalid" role="alert"><?= escape($errors['form'] ?? 'Popravi označena polja in znova vpiši obe gesli.') ?></p>
    <?php else: ?>
        <p>Vsa polja so obvezna. Za preizkus uporabi izmišljene podatke in testno geslo.</p>
    <?php endif; ?>

    <?php require __DIR__ . '/customer-fields.php'; ?>

    <fieldset>
        <legend>Geslo za prijavo</legend>
        <label>Geslo (vsaj 8 znakov)
            <input type="password" name="password" autocomplete="new-password" minlength="8" required>
            <small><?= escape($errors['password'] ?? '') ?></small>
        </label>
        <label>Ponovi geslo
            <input type="password" name="password_confirmation" autocomplete="new-password" required>
            <small><?= escape($errors['password_confirmation'] ?? '') ?></small>
        </label>
    </fieldset>

    <button type="submit">Ustvari račun</button>
    <p>Že imaš račun? <a href="<?= escape(LOGIN_URL) ?>">Prijavi se</a></p>
</form>
<?php require __DIR__ . '/footer.php'; ?>
