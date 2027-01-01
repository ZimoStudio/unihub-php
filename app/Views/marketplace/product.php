<?php

$base = '/unihub-php';

/** @var array<string, mixed> $product */
$product = is_array($product ?? null) ? $product : [];

/** @var array<string, mixed>|null $category */
$category = is_array($category ?? null) ? $category : null;

/** @var array<string, mixed>|null $seller */

$seller = is_array($seller ?? null) ? $seller : null;
$rating = $rating ?? ['average' => 0, 'count' => 0];
$isAuthenticated = $isAuthenticated ?? false;

$isOwner = $isOwner ?? false;
$isInCart = $isInCart ?? false;
$isFavorite = $isFavorite ?? false;
$cartCount = (int) ($cartCount ?? 0);

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;

unset(
    $_SESSION['flash_success'],
    $_SESSION['flash_error']
);

$conditionLabels = [
    'new' => 'New',
    'like_new' => 'Like new',
    'good' => 'Good',
    'fair' => 'Fair',
];

$images = [];

foreach ([
    $product['images'] ?? [],
    $product['thumbnail_images'] ?? [],
] as $imageGroup) {
    if (!is_array($imageGroup)) {
        continue;
    }

    foreach ($imageGroup as $image) {
        if (is_string($image) && trim($image) !== '') {
            $images[] = $image;
        }
    }
}

$images = array_values(array_unique($images));

$images = array_map(static function (string $image) use ($base): string {
    if (preg_match('/^https?:\/\//i', $image)) {
        return $image;
    }

    return rtrim($base, '/') . '/' . ltrim($image, '/');
}, $images);

$availableStock = max(
    0,
    (int) ($product['stock_quantity'] ?? 0) -
    (int) ($product['reserved_quantity'] ?? 0)
);

$isSold = ($product['status'] ?? '') === 'sold';

$isAvailable = !$isSold && (
    ($product['listing_type'] ?? '') !== 'stock' ||
    $availableStock > 0
);

$sellerName = $seller['full_name'] ?? 'UniHub Seller';

$formatPrice = static function ($price): string {
    return 'RM ' . number_format((float) $price, 2);
};

?>

<main class="product-detail-page">
    <div class="product-detail-container">

        <a href="<?= e($base) ?>/marketplace" class="product-back-link">
            <i data-lucide="arrow-left"></i>
            Back to marketplace
        </a>

        <?php if ($flashSuccess): ?>
            <div class="product-action-alert success">
                <i data-lucide="check-circle"></i>
                <span><?= e($flashSuccess) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($flashError): ?>
            <div class="product-action-alert error">
                <i data-lucide="alert-circle"></i>
                <span><?= e($flashError) ?></span>
            </div>
        <?php endif; ?>

        <div class="product-detail-grid">

            <!-- PRODUCT GALLERY -->
            <section class="product-gallery">

                <div class="product-main-image" id="productMainImage">

                    <?php if (!empty($images)): ?>

                        <img
                            src="<?= e($images[0]) ?>"
                            alt="<?= e($product['title'] ?? 'Product image') ?>"
                            id="mainProductImage"
                        >

                    <?php else: ?>

                        <div class="product-detail-no-image">
                            <i data-lucide="image"></i>
                            <span>No product image available</span>
                        </div>

                    <?php endif; ?>

                    <?php if ($isSold): ?>
                        <span class="product-detail-status sold">
                            Sold
                        </span>
                    <?php elseif (!$isAvailable): ?>
                        <span class="product-detail-status unavailable">
                            Out of stock
                        </span>
                    <?php endif; ?>

                </div>

                <?php if (count($images) > 1): ?>

                    <div class="product-thumbnail-list">

                        <?php foreach ($images as $index => $image): ?>

                            <button
                                type="button"
                                class="product-thumbnail <?= $index === 0 ? 'active' : '' ?>"
                                data-image="<?= e($image) ?>"
                                aria-label="View product image <?= $index + 1 ?>"
                            >
                                <img
                                    src="<?= e($image) ?>"
                                    alt=""
                                    loading="lazy"
                                >
                            </button>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </section>


            <!-- PRODUCT INFORMATION -->
            <section class="product-detail-information">

                <div class="product-detail-breadcrumb">

                    <a href="<?= e($base) ?>/marketplace">
                        Marketplace
                    </a>

                    <i data-lucide="chevron-right"></i>

                    <span>
                        <?= e($category['name'] ?? 'Product') ?>
                    </span>

                </div>


                <div class="product-detail-heading">

                    <div class="product-detail-tags">

                        <?php if ($category): ?>
                            <span class="product-detail-tag">
                                <?= e($category['name']) ?>
                            </span>
                        <?php endif; ?>

                        <span class="product-detail-tag">
                            <?= e(
                                $conditionLabels[$product['condition'] ?? '']
                                ?? ucfirst($product['condition'] ?? 'Unknown')
                            ) ?>
                        </span>

                    </div>

                    <h1>
                        <?= e($product['title'] ?? 'Untitled product') ?>
                    </h1>

                    <div class="product-detail-rating">

                        <i data-lucide="star"></i>

                        <?php if ($rating['count'] > 0): ?>

                            <strong>
                                <?= number_format((float) $rating['average'], 1) ?>
                            </strong>

                            <span>
                                (<?= (int) $rating['count'] ?> reviews)
                            </span>

                        <?php else: ?>

                            <span>No reviews yet</span>

                        <?php endif; ?>

                    </div>

                </div>


                <div class="product-detail-price">
                    <?= e($formatPrice($product['price'] ?? 0)) ?>
                </div>


                <div class="product-detail-divider"></div>


                <!-- AVAILABILITY -->
                <div class="product-detail-availability">

                    <span class="availability-label">Availability</span>

                    <?php if ($isSold): ?>

                        <span class="availability-value sold">
                            <i data-lucide="x-circle"></i>
                            Sold
                        </span>

                    <?php elseif (!$isAvailable): ?>

                        <span class="availability-value unavailable">
                            <i data-lucide="alert-circle"></i>
                            Out of stock
                        </span>

                    <?php elseif (($product['listing_type'] ?? '') === 'stock'): ?>

                        <span class="availability-value available">
                            <i data-lucide="check-circle"></i>
                            <?= $availableStock ?> available
                        </span>

                    <?php else: ?>

                        <span class="availability-value available">
                            <i data-lucide="check-circle"></i>
                            Available
                        </span>

                    <?php endif; ?>

                </div>


                <!-- LOCATION -->
                <div class="product-detail-location">
                    <i data-lucide="map-pin"></i>

                    <span>
                        <?= e(
                            $product['location'] ?: 'Location unavailable'
                        ) ?>
                    </span>
                </div>


                <div class="product-detail-divider"></div>


                
                <!-- SELLER -->
                <a
                    href="<?= e($base) ?>/seller/<?= e($seller['id'] ?? '') ?>"
                    class="product-detail-seller seller-profile-link"
                >
                    <div class="product-seller-avatar">

                        <?php if (!empty($seller['avatar_url'])): ?>

                            <img
                                src="<?= e($seller['avatar_url']) ?>"
                                alt="<?= e($sellerName) ?>"
                            >

                        <?php else: ?>

                            <?= e(strtoupper(substr($sellerName, 0, 1))) ?>

                        <?php endif; ?>

                    </div>

                    <div class="product-seller-information">

                        <span class="seller-label">Sold by</span>

                        <strong>
                            <?= e($sellerName) ?>

                            <?php if (!empty($seller['is_student_verified'])): ?>
                                <i
                                    data-lucide="badge-check"
                                    class="verified-icon"
                                    title="Verified student"
                                ></i>
                            <?php endif; ?>
                        </strong>

                        <span>
                            <?= e($seller['university'] ?? 'UniHub Seller') ?>
                        </span>

                    </div>

                    <div class="seller-profile-arrow">
                        <i data-lucide="chevron-right"></i>
                    </div>
                </a>



                <?php if (!$isAuthenticated): ?>

                    <div class="product-login-notice">
                        <i data-lucide="info"></i>

                        <span>
                            Log in to interact with sellers and use marketplace features.
                        </span>
                    </div>

                <?php elseif ($isOwner): ?>

                    <div class="product-owner-notice">
                        This is your listing.
                    </div>

                <?php endif; ?>


                <?php if ($isAuthenticated && !$isOwner): ?>

                    <div class="product-action-buttons">

                        <!-- ADD TO CART -->
                        <form
                            method="POST"
                            action="<?= e($base) ?>/listing/<?= e($product['id']) ?>/cart"
                            class="product-action-form"
                        >
                            <?= csrf_field() ?>

                            <input type="hidden" name="action" value="cart">

                            <button
                                type="submit"
                                class="product-cart-button"
                                <?= $isInCart ? '' : (!$isAvailable ? 'disabled' : '') ?>
                            >
                                <i data-lucide="<?= $isInCart ? 'shopping-cart' : 'shopping-bag' ?>"></i>

                                <?= $isInCart ? 'Remove from Cart' : 'Add to Cart' ?>
                            </button>
                        </form>


                        <!-- ADD TO FAVOURITE -->
                        <form
                            method="POST"
                            action="<?= e($base) ?>/listing/<?= e($product['id']) ?>/favorite"
                            class="product-action-form"
                        >
                            <?= csrf_field() ?>

                            <input type="hidden" name="action" value="favorite">

                            <button
                                type="submit"
                                class="product-favorite-button <?= $isFavorite ? 'active' : '' ?>"
                                aria-label="<?= $isFavorite ? 'Remove from Favourite' : 'Add to Favourite' ?>"
                                title="<?= $isFavorite ? 'Remove from Favourite' : 'Add to Favourite' ?>"
                            >
                                <i data-lucide="heart"></i>
                                <?= $isFavorite ? 'Saved' : 'Favourite' ?>
                            </button>
                        </form>

                    </div>

                    <p class="product-cart-counter">
                        <?= $cartCount ?> / 20 products in your Cart
                    </p>

                <?php endif; ?>


            </section>

        </div>


        <!-- DESCRIPTION -->
        <section class="product-description-section">

            <div class="product-section-heading">
                <h2>Product description</h2>
            </div>

            <div class="product-description-content">

                <?php if (!empty($product['description'])): ?>

                    <?= nl2br(e($product['description'])) ?>

                <?php else: ?>

                    <p>No description provided by the seller.</p>

                <?php endif; ?>

            </div>

        </section>

    </div>
</main>