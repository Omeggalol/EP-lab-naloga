<?php
$title = $coffee['name'];
require __DIR__ . '/header.php';
?>
<article class="detail">
    <div class="gallery">
        <?php $shown = 0; ?>
        <?php foreach ($coffee['images'] as $image): ?>
            <?php if (photo($image['path'])): ?>
                <div class="pack">
                    <img src="<?= escape($image['path']) ?>" alt="<?= escape($image['alt_text']) ?>">
                </div>
                <?php $shown++; ?>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php if (!$shown): ?><div class="pack"><div class="placeholder">Simbolična slika</div></div><?php endif; ?>
    </div>
    <div>
        <h1><?= escape($coffee['name']) ?></h1>
        <strong><?= price($coffee['price_eur']) ?></strong>
        <p><?= escape($coffee['description']) ?></p>
        <dl>
            <dt>Poreklo</dt><dd><?= escape($coffee['origin']) ?></dd>
            <dt>Praženje</dt><dd><?= escape(ucfirst($coffee['roast'])) ?></dd>
            <dt>Pakiranje</dt><dd><?= weight($coffee['weight_grams']) ?></dd>
        </dl>
        <?php if (isset($customer)): ?>
            <?php require __DIR__ . '/add-to-cart.php'; ?>
        <?php elseif (!isset($staff)): ?>
            <p><a href="<?= escape(LOGIN_URL) ?>">Prijavi se</a> za dodajanje v košarico.</p>
        <?php endif; ?>
    </div>
</article>
<?php require __DIR__ . '/footer.php'; ?>
