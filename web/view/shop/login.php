<?php
if (!defined('LOGIN_URL')) {
    http_response_code(404);
    exit;
}

$title = 'Prijava';
$back = BASE_URL;
require __DIR__ . '/header.php';
?>
<form class="account login" action="<?= escape(LOGIN_URL) ?>" method="post">
    <input type="hidden" name="csrf_token" value="<?= escape($token) ?>">
    <h1>Prijava</h1>
    <?php if ($error !== ''): ?>
        <p class="notice invalid" role="alert"><?= escape($error) ?></p>
    <?php endif; ?>

    <label>E-poštni naslov
        <input type="email" name="email" autocomplete="username" maxlength="254"
               value="<?= escape($email) ?>" required>
    </label>
    <label>Geslo
        <input type="password" name="password" autocomplete="current-password" required>
    </label>
    <button type="submit">Prijavi se</button>
    <p>Administrator in prodajalec po vnosu gesla potrdita še osebno potrdilo.</p>
    <p>Še nimaš računa? <a href="<?= escape(REGISTER_URL) ?>">Registriraj se</a></p>
</form>
<?php require __DIR__ . '/footer.php'; ?>
