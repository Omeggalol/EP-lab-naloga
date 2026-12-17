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

    <fieldset id="captcha">
        <legend>Varnostno preverjanje</legend>
        <input type="hidden" name="captcha_id" value="<?= escape($captcha['id']) ?>">
        <img width="200" height="60" src="data:image/png;base64,<?= escape($captcha['image']) ?>"
             alt="Slika s petimi številkami za prepis">
        <label>Prepiši pet številk s slike
            <input name="captcha" type="text" inputmode="numeric" pattern="[0-9]{5}" maxlength="5"
                   autocomplete="off" required>
            <small><?= escape($errors['captcha'] ?? '') ?></small>
        </label>
    </fieldset>
    <div class="registration-actions">
        <button type="submit">Ustvari račun</button>
        <button type="submit" name="refresh_captcha" value="1" formnovalidate>Nova slika</button>
    </div>
    <p>Že imaš račun? <a href="<?= escape(LOGIN_URL) ?>">Prijavi se</a></p>
</form>
<script defer src="<?= escape(BASE_URL) ?>assets/js/captcha.js"></script>
<?php require __DIR__ . '/footer.php'; ?>
