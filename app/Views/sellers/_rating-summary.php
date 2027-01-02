<?php
$summary = $ratingSummary ?? ['review_count' => 0, 'average_rating' => 0, 'distribution' => []];
$count = (int)($summary['review_count'] ?? 0);
$average = (float)($summary['average_rating'] ?? 0);
?>
<section class="seller-rating-panel" aria-label="Seller ratings">
    <div class="seller-rating-overview">
        <strong><?= number_format($average, 1) ?></strong>
        <div>
            <div class="seller-rating-stars" aria-label="<?= number_format($average, 1) ?> out of 5 stars">
                <?php for ($i=1; $i<=5; $i++): ?><span class="<?= $i <= round($average) ? 'filled' : '' ?>">★</span><?php endfor; ?>
            </div>
            <span><?= $count ?> <?= $count === 1 ? 'review' : 'reviews' ?></span>
        </div>
    </div>
    <div class="seller-rating-breakdown">
        <?php for ($star=5; $star>=1; $star--):
            $amount = (int)($summary['distribution'][$star] ?? 0);
            $percent = $count > 0 ? ($amount / $count) * 100 : 0;
        ?>
            <div class="seller-rating-row">
                <span><?= $star ?> ★</span>
                <div><i style="width:<?= number_format($percent, 2, '.', '') ?>%"></i></div>
                <small><?= $amount ?></small>
            </div>
        <?php endfor; ?>
    </div>
</section>
