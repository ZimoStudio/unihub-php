
<?php

$base = '/unihub-php';

$sellerName = trim($order['seller_name'] ?? '') ?: 'UniHub Seller';

$avatar = $order['seller_avatar'] ?? null;

$initial = strtoupper(substr($sellerName, 0, 1));

?>

<div class="review-page">

    <div class="review-breadcrumb">
        <a href="<?= e($base) ?>/orders">My Orders</a>
        <span>/</span>
        <span>Write a Review</span>
    </div>

    <div class="review-form-card">

        <div class="review-page-heading">
            <div class="review-heading-icon">
                <i data-lucide="star"></i>
            </div>

            <h1>Rate Your Experience</h1>

            <p>
                Share your experience with this seller to help
                other UniHub students.
            </p>
        </div>

        <div class="review-seller-info">

            <?php if (!empty($avatar)): ?>

                <img
                    src="<?= e($avatar) ?>"
                    alt="<?= e($sellerName) ?>"
                >

            <?php else: ?>

                <div class="review-avatar-placeholder">
                    <?= e($initial) ?>
                </div>

            <?php endif; ?>

            <div>
                <strong><?= e($sellerName) ?></strong>

                <?php if (!empty($order['seller_username'])): ?>
                    <span>
                        @<?= e($order['seller_username']) ?>
                    </span>
                <?php endif; ?>

                <small>
                    Order #<?= e(substr($order['id'], 0, 8)) ?>
                </small>
            </div>

        </div>

        <form
            action="<?= e($base) ?>/orders/<?= e($order['id']) ?>/review"
            method="POST"
            class="review-form"
        >

            <?= csrf_field() ?>

            <div class="review-rating-field">

                <label>How was your experience?</label>

                <div
                    class="review-star-picker"
                    id="reviewStarPicker"
                    role="radiogroup"
                    aria-label="Seller rating"
                >

                    <?php for ($i = 1; $i <= 5; $i++): ?>

                        <button
                            type="button"
                            class="review-star"
                            data-rating="<?= $i ?>"
                            aria-label="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>"
                            aria-checked="false"
                            role="radio"
                        >
                            <i data-lucide="star"></i>
                        </button>

                    <?php endfor; ?>

                </div>

                <strong
                    id="reviewRatingLabel"
                    class="review-rating-label"
                >
                    Select your rating
                </strong>

                <input
                    type="hidden"
                    name="rating"
                    id="reviewRating"
                    value=""
                    required
                >

            </div>

            <div class="review-comment-field">

                <label for="reviewComment">
                    Your Review
                    <span>Optional</span>
                </label>

                <textarea
                    name="comment"
                    id="reviewComment"
                    rows="6"
                    maxlength="2000"
                    placeholder="Tell other students about your experience with this seller..."
                ></textarea>

                <div class="review-character-count">
                    <span id="reviewCharacterCount">0</span>/2000
                </div>

            </div>

            <div class="review-form-actions">

                <a
                    href="<?= e($base) ?>/orders"
                    class="review-cancel-button"
                >
                    Cancel
                </a>

                <button
                    type="submit"
                    class="review-submit-button"
                    id="reviewSubmitButton"
                    disabled
                >
                    Submit Review
                    <i data-lucide="arrow-right"></i>
                </button>

            </div>

        </form>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const stars = document.querySelectorAll('.review-star');
    const ratingInput = document.getElementById('reviewRating');
    const ratingLabel = document.getElementById('reviewRatingLabel');
    const submitButton = document.getElementById('reviewSubmitButton');

    const commentInput = document.getElementById('reviewComment');
    const characterCount = document.getElementById('reviewCharacterCount');

    const labels = {
        1: 'Poor',
        2: 'Fair',
        3: 'Good',
        4: 'Very Good',
        5: 'Excellent'
    };

    let selectedRating = 0;

    function updateStars(rating) {
        stars.forEach(function (star) {
            const value = Number(star.dataset.rating);

            star.classList.toggle('active', value <= rating);
            star.setAttribute(
                'aria-checked',
                value === selectedRating ? 'true' : 'false'
            );
        });
    }

    stars.forEach(function (star) {
        star.addEventListener('click', function () {
            selectedRating = Number(this.dataset.rating);

            ratingInput.value = selectedRating;
            ratingLabel.textContent = labels[selectedRating];

            submitButton.disabled = false;

            updateStars(selectedRating);
        });

        star.addEventListener('mouseenter', function () {
            updateStars(Number(this.dataset.rating));
        });
    });

    document
        .getElementById('reviewStarPicker')
        .addEventListener('mouseleave', function () {
            updateStars(selectedRating);
        });

    commentInput.addEventListener('input', function () {
        characterCount.textContent = this.value.length;
    });
});
</script>
