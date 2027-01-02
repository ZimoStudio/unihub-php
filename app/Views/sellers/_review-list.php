<section class="seller-reviews-section">
    <div class="seller-reviews-heading">
        <div><h2>Seller Reviews</h2><p>Feedback shared by students after completed orders.</p></div>
    </div>
    <?php if (empty($sellerReviews)): ?>
        <div class="seller-reviews-empty">This seller has not received any reviews yet.</div>
    <?php else: ?>
        <div class="seller-reviews-list">
            <?php foreach ($sellerReviews as $review): ?>
                <article class="seller-review-card">
                    <div class="seller-review-top">
                        <strong><?= e($review['buyer_name'] ?: 'UniHub Buyer') ?></strong>
                        <span><?= e(date('d M Y', strtotime($review['created_at']))) ?></span>
                    </div>
                    <div class="seller-review-stars"><?php for($i=1;$i<=5;$i++): ?><span class="<?= $i <= (int)$review['rating'] ? 'filled' : '' ?>">★</span><?php endfor; ?></div>
                    <?php if (trim((string)($review['comment'] ?? '')) !== ''): ?>
                        <p><?= nl2br(e($review['comment'])) ?></p>
                    <?php else: ?>
                        <p class="seller-review-no-comment">Buyer left a rating without a written comment.</p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
