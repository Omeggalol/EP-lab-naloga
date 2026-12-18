<?php if ($coffee['rating_count']): ?>
    <?php
    $count = (int) $coffee['rating_count'];
    $word = match ($count % 100) {
        1 => 'ocena', 2 => 'oceni', 3, 4 => 'ocene', default => 'ocen'
    };
    ?>
    <span class="rating-summary">
        <b aria-hidden="true">★</b> <?= number_format($coffee['average_score'], 1, ',', '') ?> / 5 · <?= $count ?> <?= $word ?>
    </span>
<?php else: ?>
    <span class="rating-summary">Brez ocen</span>
<?php endif; ?>
