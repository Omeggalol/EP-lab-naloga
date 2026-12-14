<?php
declare(strict_types=1);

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

$title = $slug === null ? 'Kava v zrnju' : ($coffee['name'] ?? 'Kave ni mogoče najti');
?>
<!doctype html>
<html lang="sl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escape($title) ?> · Zrno</title>
    <link rel="stylesheet" href="assets/css/shop.css">
    <script defer src="assets/js/shop.js"></script>
</head>
<body>
<svg class="symbols" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <symbol id="bean" viewBox="0 0 24 24">
        <path d="M17.8 2.4C13 .5 6.7 4.1 3.8 9.1c-2.6 4.4-2.4 9.1 1 11.6 4-2 5-5.3 5.9-9.2.9-3.8 3.1-7.1 7.1-9.1Zm1.7 1.3c-3.4 1.8-5.8 5-6.5 8.6-.9 4.1-2.8 7.7-6.1 9.5 4.4 1.3 10.1-1.6 13.3-7.1 2.4-4.1 2.4-8.5-.7-11Z" fill="currentColor" stroke="none"/>
    </symbol>
    <symbol id="arrow" viewBox="0 0 24 24"><path d="M4 12h16m-7-7 7 7-7 7"/></symbol>
    <symbol id="book" viewBox="0 0 24 24"><path d="M12 6Q7 3 2 5v14q5-2 10 1 5-3 10-1V5q-5-2-10 1v14"/></symbol>
</svg>
<header>
    <div class="wrap bar">
        <a class="brand" href="./"><svg aria-hidden="true"><use href="#bean"/></svg>Zrno</a>
        <a class="nav" href="./" <?= $slug === null ? 'aria-current="page"' : '' ?>>Katalog</a>
        <button type="button" class="guide" id="open-guide" hidden>
            <svg aria-hidden="true"><use href="#book"/></svg>Vodnik po praženju
        </button>
        <form class="search" role="search" id="filters" method="get" action="./">
            <input name="q" type="search" maxlength="100" placeholder="Išči po kavi, poreklu, okusu …"
                   aria-label="Iskanje kav" title="Besedo izključiš z minusom, na primer lavazza -forte"
                   value="<?= escape($query) ?>">
            <button type="submit" aria-label="Išči">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="7"/><path d="m16 16 5 5"/></svg>
            </button>
        </form>
    </div>
</header>
<main class="wrap">
    <?php if ($slug === null): ?>
        <section class="hero">
            <div class="kicker">Izbor kav</div>
            <h1>Kava v zrnju</h1>
            <p>Od nežnih cvetličnih not do intenzivnega espressa.</p>
        </section>
        <div class="toolbar">
            <fieldset>
                <legend class="sr">Stopnja praženja</legend>
                <?php foreach (['' => 'Vse kave'] + CoffeeDB::ROASTS as $key => $label): ?>
                    <label class="chip">
                        <input form="filters" type="radio" name="roast" value="<?= $key ?>" <?= $key === $roast ? 'checked' : '' ?>>
                        <?php if ($key !== ''): ?>
                            <svg class="<?= $key ?>" aria-hidden="true"><use href="#bean"/></svg>
                        <?php endif; ?>
                        <?= $label ?>
                    </label>
                <?php endforeach; ?>
            </fieldset>
            <label class="sort">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4v16m-4-4 4 4 4-4M17 20V4m-4 4 4-4 4 4"/></svg>
                <select name="sort" form="filters" aria-label="Razvrsti kave">
                    <?php foreach (CoffeeDB::SORTS as $key => $label): ?>
                        <option value="<?= $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <noscript><button form="filters" type="submit">Prikaži</button></noscript>
        </div>
        <section id="results" aria-label="Rezultati iskanja">
            <?php require __DIR__ . '/list.php'; ?>
        </section>
    <?php else: ?>
        <a class="back" href="<?= escape($back) ?>"><svg aria-hidden="true"><use href="#arrow"/></svg>Nazaj na kave</a>
        <?php if ($coffee === null): ?>
            <h1>Kave ni mogoče najti</h1>
            <p>Izbrana kava trenutno ni v ponudbi.</p>
        <?php else: ?>
            <?php require __DIR__ . '/detail.php'; ?>
        <?php endif; ?>
    <?php endif; ?>
</main>
<dialog id="roasts" aria-labelledby="guide-title">
    <form method="dialog"><button aria-label="Zapri">×</button></form>
    <h2 id="guide-title">Vodnik po praženju</h2>
    <h3>Svetlo praženje</h3>
    <p>Če uživaš v sadnih in cvetličnih notah ter živahni kislini, začni s svetlejšimi zrni.</p>
    <h3>Srednje praženje</h3>
    <p>Za uravnoteženo skodelico z več sladkobe in pogosto z okusom po oreščkih ali karameli.</p>
    <h3>Temno praženje</h3>
    <p>Za ljubitelje polnega okusa, izrazite grenkobe in temne čokolade. Lepo se poda k mleku.</p>
</dialog>
<footer class="wrap">Zrno · Študentska trgovina <span>Cene in opisi so vzorčni.</span></footer>
</body>
</html>
