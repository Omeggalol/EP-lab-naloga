<?php
if ($profile) {
    $title = 'Moj profil';
    $action = ADMIN_URL . '/profile';
} elseif ($seller) {
    $title = 'Uredi prodajalca';
    $action = ADMIN_URL . '/sellers/edit?id=' . $seller['id'];
} else {
    $title = 'Dodaj prodajalca';
    $action = ADMIN_URL . '/sellers/add';
}
$back = BASE_URL;
require __DIR__ . '/../shop/header.php';
?>
<form class="account staff" action="<?= escape($action) ?>" method="post" enctype="multipart/form-data">
    <h1><?= escape($title) ?></h1>
    <input type="hidden" name="csrf_token" value="<?= escape($token) ?>">
    <?php if ($errors): ?>
        <p class="notice invalid" role="alert"><?= escape($errors['form'] ?? 'Popravi označena polja.') ?>
            <?= $profile ? '' : 'Če želiš poslati potrdilo, ga izberi znova.' ?></p>
    <?php elseif ($profile): ?>
        <p>Po spremembi podatkov se še naprej prijavljaš z istim osebnim potrdilom.</p>
    <?php endif; ?>

    <?php require __DIR__ . '/../personal-fields.php'; ?>

    <?php if ($profile): ?>
        <a href="<?= escape(ADMIN_URL) ?>/profile/password">Spremeni geslo</a>
    <?php elseif (!$seller): ?>
        <?php require __DIR__ . '/../password-fields.php'; ?>
    <?php endif; ?>
    <?php if (!$profile): ?>
        <fieldset>
            <legend>Osebno potrdilo</legend>
            <?php if ($seller): ?>
                <div class="wide">Trenutni odtis SHA-256<br>
                    <code><?= escape($seller['fingerprint'] ?? 'Ni povezanega potrdila') ?></code>
                </div>
                <div class="wide">Za ohranitev potrdila pusti polje prazno. Z izbiro novega prekličeš staro.</div>
            <?php endif; ?>
            <label class="wide">Javno potrdilo (.crt v zapisu PEM, do 16 KB)
                <input type="file" name="certificate" accept=".crt,.pem" <?= $seller ? '' : 'required' ?>>
                <small><?= escape($errors['certificate'] ?? '') ?></small>
            </label>
            <div class="wide">Zasebni ključ in datoteka PFX ostaneta pri prodajalcu.</div>
        </fieldset>
    <?php endif; ?>
    <div class="profile-actions">
        <button type="submit"><?= $profile || $seller ? 'Shrani spremembe' : 'Dodaj prodajalca' ?></button>
        <a href="<?= escape(ADMIN_URL) ?>">Prekliči</a>
    </div>
</form>
<?php require __DIR__ . '/../shop/footer.php'; ?>
