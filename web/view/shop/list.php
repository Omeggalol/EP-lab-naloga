<?php
$title = 'Kava v zrnju';
require __DIR__ . '/header.php';
?>
<script defer src="assets/js/shop.js"></script>
<h1>Kava v zrnju</h1>
<form id="filters" method="get" action="./" role="search">
    <input type="search" name="q" maxlength="100" value="<?= escape($query) ?>"
           aria-label="Iskanje kav" placeholder="Išči po imenu, poreklu ali okusu">
    <select name="roast" aria-label="Praženje">
        <option value="">Vsa praženja</option>
        <?php foreach (CoffeeDB::ROASTS as $key => $label): ?>
            <option value="<?= $key ?>" <?= $key === $roast ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
    </select>
    <select name="sort" aria-label="Razvrsti kave">
        <?php foreach (CoffeeDB::SORTS as $key => $label): ?>
            <option value="<?= $key ?>" <?= $key === $sort ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Išči</button>
</form>

<section id="results" aria-label="Rezultati iskanja">
    <div class="summary">
        <span role="status">Število kav: <?= count($coffees) ?></span>
        <?php if ($filters): ?><a href="./">Počisti filtre</a><?php endif; ?>
    </div>
    <?php if (empty($coffees)): ?>
        <p>Ni zadetkov. Poskusi z drugim imenom kave ali spremeni praženje.</p>
    <?php endif; ?>
    <div class="grid">
        <?php foreach ($coffees as $coffee): ?>
            <?php $params = ['coffee' => $coffee['slug']] + $filters; ?>
            <article class="card">
                <a href="?<?= escape(http_build_query($params)) ?>">
                    <div class="pack">
                        <?php if (photo($coffee['path'] ?? '')): ?>
                            <img src="<?= escape($coffee['path']) ?>" alt="<?= escape($coffee['alt_text']) ?>" loading="lazy">
                        <?php else: ?>
                            <div class="placeholder">Simbolična slika</div>
                        <?php endif; ?>
                    </div>
                    <h2><?= escape($coffee['name']) ?></h2>
                    <span><?= escape($coffee['origin']) ?> · <?= weight($coffee['weight_grams']) ?></span>
                    <?php require __DIR__ . '/rating-summary.php'; ?>
                    <strong><?= price($coffee['price_eur']) ?></strong>
                </a>
                <?php require __DIR__ . '/add-to-cart.php'; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
