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
    <p>Še nimaš računa? <a href="<?= escape(REGISTER_URL) ?>">Registriraj se</a></p>
</form>
<section class="account login staff-login">
    <div>
        <svg width="44" height="44" viewBox="0 0 44 44" fill="none" aria-hidden="true">
            <circle cx="22" cy="22" r="22" fill="#174630"/>
            <g stroke="white" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 10 32 14V21Q32 29 22 34Q12 29 12 21V14Z"/>
                <path d="m17.5 22 3 3 6-7"/>
            </g>
        </svg>
        <div>
            <h2>Prijava osebja</h2>
            <p>Za prodajalce in administratorja</p>
        </div>
    </div>
    <?php if ($staffError !== ''): ?>
        <p class="notice invalid" role="alert"><?= escape($staffError) ?></p>
    <?php endif; ?>
    <form action="<?= escape(STAFF_URL) ?>" method="post">
        <input type="hidden" name="csrf_token" value="<?= escape($token) ?>">
        <button class="staff-link" type="submit">Prijava s potrdilom</button>
    </form>
</section>
<?php require __DIR__ . '/footer.php'; ?>
