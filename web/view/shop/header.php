<?php

function escape(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function price(string $value): string
{
    return number_format((float) $value, 2, ',', '.') . ' €';
}

function weight(int $grams): string
{
    return $grams % 1000 === 0 ? ($grams / 1000) . ' kg' : $grams . ' g';
}

function photo(string $path): string
{
    // Slike se strežejo iz javnih map trgovine.
    if (!preg_match('~^(?:assets/images|uploads)/[a-zA-Z0-9_/-]+\.(?:png|jpe?g|webp|avif)$~iD', $path)
        || !is_file(__DIR__ . '/../../public/' . $path)) {
        return '';
    }
    return $path;
}

?>
<!doctype html>
<html lang="sl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escape($title) ?> · Zrno</title>
    <link rel="stylesheet" href="<?= escape(BASE_URL) ?>assets/css/shop.css">
    <script defer src="<?= escape(BASE_URL) ?>assets/js/session.js"
            data-home="<?= escape(BASE_URL) ?>" <?= !empty($_SESSION['session_changed']) ? 'data-changed' : '' ?>></script>
    <?php unset($_SESSION['session_changed']); ?>
</head>
<body>
<header>
    <a class="brand" href="<?= escape(BASE_URL) ?>">
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor">
            <path d="M17.8 2.4C13 .5 6.7 4.1 3.8 9.1c-2.6 4.4-2.4 9.1 1 11.6 4-2 5-5.3 5.9-9.2.9-3.8 3.1-7.1 7.1-9.1Zm1.7 1.3c-3.4 1.8-5.8 5-6.5 8.6-.9 4.1-2.8 7.7-6.1 9.5 4.4 1.3 10.1-1.6 13.3-7.1 2.4-4.1 2.4-8.5-.7-11Z" fill="currentColor" stroke="none"/>
        </svg>Zrno
    </a>
    <nav aria-label="Glavna navigacija">
        <?php $viewer = ViewHelper::$viewer; ?>
        <?php if ($viewer): ?>
            <?php if (isset($viewer['role'])): ?>
                <?php $isAdmin = $viewer['role'] === 'admin'; $home = $isAdmin ? ADMIN_URL : SELLER_URL; ?>
                <a href="<?= escape($home) ?>"><?= $isAdmin ? 'Administracija' : 'Prodaja' ?></a>
                <a href="<?= escape($home) ?>/profile">Profil</a>
            <?php else: ?>
                <span>Živjo, <?= escape($viewer['first_name']) ?>!</span>
                <a href="<?= escape(CART_URL) ?>">Košarica</a>
                <a href="<?= escape(ORDERS_URL) ?>">Moja naročila</a>
                <a href="<?= escape(PROFILE_URL) ?>">Profil</a>
            <?php endif; ?>
            <form action="<?= escape(LOGOUT_URL) ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?= escape($viewer['logout_token']) ?>">
                <button type="submit">Odjava</button>
            </form>
        <?php else: ?>
            <a href="<?= escape(LOGIN_URL) ?>">Prijava</a>
            <a href="<?= escape(REGISTER_URL) ?>">Registracija</a>
        <?php endif; ?>
    </nav>
</header>
<main>
<?php if (isset($back) && $back !== BASE_URL): ?>
    <a class="back-link" href="<?= escape($back) ?>">← Nazaj na kave</a>
<?php endif; ?>
