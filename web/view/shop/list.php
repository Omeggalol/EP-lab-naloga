<div class="summary">
    <span role="status">Število kav: <?= count($coffees) ?><?= $query !== '' ? ' za »' . escape($query) . '«' : '' ?></span>
    <?php if ($filters): ?><a href="./">Počisti filtre</a><?php endif; ?>
</div>
<?php if (!$coffees): ?>
    <div class="empty">
        <h2>Ni zadetkov</h2>
        <p>Poskusi z drugim imenom kave ali izberi drugo stopnjo praženja.</p>
        <a href="./">Prikaži vse kave</a>
    </div>
<?php endif; ?>
<div class="grid">
    <?php foreach ($coffees as $index => $item): ?>
        <?php $image = photo($item['path'] ?? ''); ?>
        <a class="card" href="?<?= escape(http_build_query(['coffee' => $item['slug']] + $filters)) ?>">
            <div class="pack">
                <?php if ($image): ?>
                    <img src="<?= escape($image) ?>" alt="<?= escape($item['alt_text']) ?>" <?= $index >= 4 ? 'loading="lazy"' : '' ?>>
                <?php else: ?>
                    <div class="placeholder">Simbolična slika</div>
                <?php endif; ?>
                <span class="weight"><?= weight($item['weight_grams']) ?></span>
            </div>
            <div class="caption">
                <p><?= escape($item['origin']) ?> <span>·</span> <?= escape($item['roast']) ?> praženje</p>
                <h2><?= escape($item['name']) ?></h2>
                <div class="bottom">
                    <strong><?= price($item['price_eur']) ?></strong>
                    <svg aria-hidden="true"><use href="#arrow"/></svg>
                </div>
            </div>
        </a>
    <?php endforeach; ?>
</div>
