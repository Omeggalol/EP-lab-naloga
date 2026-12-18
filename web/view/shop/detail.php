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
        <?php require __DIR__ . '/rating-summary.php'; ?>
        <strong><?= price($coffee['price_eur']) ?></strong>
        <p><?= escape($coffee['description']) ?></p>
        <dl>
            <dt>Poreklo</dt><dd><?= escape($coffee['origin']) ?></dd>
            <dt>Praženje</dt><dd><?= escape(ucfirst($coffee['roast'])) ?></dd>
            <dt>Pakiranje</dt><dd><?= weight($coffee['weight_grams']) ?></dd>
        </dl>
        <?php if (isset($customer)): ?>
            <?php require __DIR__ . '/add-to-cart.php'; ?>
            <form class="rating" id="ocena" action="<?= escape($ratingUrl) ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?= escape($ratingToken) ?>">
                <fieldset>
                    <legend>Tvoja ocena<?= $myScore ? ' · ' . (int) $myScore . ' / 5' : '' ?></legend>
                    <div class="stars">
                        <?php for ($score = 1; $score <= 5; $score++): ?>
                            <label>
                                <input type="radio" name="score" value="<?= $score ?>" required
                                       aria-label="<?= $score ?> od 5" <?= $myScore === $score ? 'checked' : '' ?>>
                                <span aria-hidden="true"></span>
                            </label>
                        <?php endfor; ?>
                    </div>
                </fieldset>
                <button type="submit"><?= $myScore ? 'Spremeni oceno' : 'Oceni kavo' ?></button>
                <?php if ($saved): ?>
                    <p class="notice valid" role="status">Ocena je shranjena.</p>
                <?php endif; ?>
            </form>
        <?php elseif (!isset($staff)): ?>
            <p><a href="<?= escape(LOGIN_URL) ?>">Prijavi se</a> za nakup in ocenjevanje kave.</p>
        <?php endif; ?>
    </div>
</article>
<?php require __DIR__ . '/footer.php'; ?>
