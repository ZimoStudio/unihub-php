
<?php

$base = '/unihub-php';

$sellerName = trim($seller['full_name'] ?? '') ?: 'UniHub Seller';
$username = trim($seller['username'] ?? '');
$avatar = $seller['avatar_url'] ?? null;
$about = trim($seller['about_me'] ?? '');
$university = trim($seller['university'] ?? '');
$isVerified = !empty($seller['is_student_verified']);

$initial = strtoupper(substr($sellerName, 0, 1));

$formatImage = static function (?string $path) use ($base): string {
    if (!$path) {
        return '';
    }

    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }

    return $base . '/' . ltrim($path, '/');
};

$shopName = trim($seller['shop_name'] ?? '');
$shopDescription = trim($seller['shop_description'] ?? '');
$shopLogo = $formatImage($seller['shop_logo_url'] ?? null);
$shopCover = $formatImage($seller['shop_cover_url'] ?? null);

$hasShopInfo = (
    $shopName !== '' ||
    $shopDescription !== '' ||
    $shopLogo !== '' ||
    $shopCover !== ''
);

$formatPrice = static function ($price): string {
    return 'RM ' . number_format((float) $price, 2);
};

?>

<div class="seller-page">

    <!-- =====================================
         BREADCRUMB
    ====================================== -->

    <div class="seller-breadcrumb">
        <a href="<?= e($base) ?>/">Home</a>
        <i data-lucide="chevron-right"></i>
        <span>Seller Profile</span>
    </div>

    <!-- =====================================
         SHOP BRANDING
    ====================================== -->

    <?php if ($hasShopInfo): ?>

        <section class="seller-shop-branding">

            <!-- SHOP COVER -->
            <div class="seller-shop-cover">

                <?php if ($shopCover !== ''): ?>

                    <img
                        src="<?= e($shopCover) ?>"
                        alt="<?= e($shopName ?: 'Shop cover') ?>"
                    >

                <?php else: ?>

                    <div class="seller-shop-cover-placeholder"></div>

                <?php endif; ?>

            </div>

            <!-- SHOP IDENTITY -->
            <div class="seller-shop-identity">

                <div class="seller-shop-logo">

                    <?php if ($shopLogo !== ''): ?>

                        <img
                            src="<?= e($shopLogo) ?>"
                            alt="<?= e($shopName ?: 'Shop logo') ?>"
                        >

                    <?php else: ?>

                        <span>
                            <?= e(strtoupper(substr($shopName ?: $sellerName, 0, 1))) ?>
                        </span>

                    <?php endif; ?>

                </div>

                <div class="seller-shop-details">

                    <span class="seller-shop-label">
                        UNIHUB SHOP
                    </span>

                    <h2>
                        <?= e($shopName ?: $sellerName) ?>
                    </h2>

                    <?php if ($shopDescription !== ''): ?>

                        <p>
                            <?= nl2br(e($shopDescription)) ?>
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        </section>

    <?php endif; ?>

    <!-- =====================================
         SELLER PROFILE
    ====================================== -->

    <section class="seller-profile-header">

        <div class="seller-profile-main">

            <!-- SELLER AVATAR -->
            <div class="seller-profile-avatar">

                <?php if (!empty($avatar)): ?>

                    <img
                        src="<?= e($formatImage($avatar)) ?>"
                        alt="<?= e($sellerName) ?>"
                    >

                <?php else: ?>

                    <span><?= e($initial) ?></span>

                <?php endif; ?>

            </div>

            <!-- SELLER DETAILS -->
            <div class="seller-profile-details">

                <div class="seller-profile-name">

                    <h1><?= e($sellerName) ?></h1>

                    <?php if ($isVerified): ?>

                        <span class="seller-verified-badge">
                            <i data-lucide="badge-check"></i>
                            Verified Student
                        </span>

                    <?php endif; ?>

                </div>

                <?php if ($username !== ''): ?>

                    <p class="seller-username">
                        @<?= e($username) ?>
                    </p>

                <?php endif; ?>

                <?php if ($university !== ''): ?>

                    <div class="seller-university">
                        <i data-lucide="graduation-cap"></i>
                        <?= e($university) ?>
                    </div>

                <?php endif; ?>

                <?php if ($about !== ''): ?>

                    <p class="seller-about">
                        <?= nl2br(e($about)) ?>
                    </p>

                <?php else: ?>

                    <p class="seller-about seller-about-empty">
                        This seller hasn't added a description yet.
                    </p>

                <?php endif; ?>

            </div>

        </div>

        <!-- SELLER STATS -->
        <div class="seller-profile-stats">

            <div class="seller-stat">

                <strong>
                    <?= (int) $listingCount ?>
                </strong>

                <span>Active Listings</span>

            </div>

            <div class="seller-stat">

                <strong>
                    <?= $isVerified ? 'Verified' : 'Unverified' ?>
                </strong>

                <span>Student Status</span>

            </div>

        </div>

    </section>

    <!-- =====================================
         SELLER RATINGS & REVIEWS
    ====================================== -->

    <section class="seller-ratings-container">

        <?php
        $ratingSummary = $ratingSummary ?? [
            'review_count' => 0,
            'average_rating' => 0,
            'distribution' => [],
        ];

        $sellerReviews = $sellerReviews ?? [];
        ?>

        <?php require BASE_PATH . '/app/Views/sellers/_rating-summary.php'; ?>

        <?php require BASE_PATH . '/app/Views/sellers/_review-list.php'; ?>

    </section>

    <!-- =====================================
         SELLER LISTINGS
    ====================================== -->

    <section class="seller-listings-section">

        <div class="seller-listings-heading">

            <div>
                <h2>Seller's Listings</h2>
                <p>
                    Browse products currently available from this seller.
                </p>
            </div>

            <span class="seller-listing-count">
                <?= (int) $listingCount ?>
                <?= $listingCount === 1 ? 'product' : 'products' ?>
            </span>

        </div>

        <?php if (!empty($listings)): ?>

            <div class="seller-product-grid">

                <?php foreach ($listings as $item): ?>

                    <?php
                    $image = $formatImage($item['image_path'] ?? null);

                    $listingType = strtolower(
                        $item['listing_type'] ?? 'used'
                    );

                    $condition = $item['condition_type'] ?? '';

                    $availableStock = max(
                        0,
                        (int) ($item['stock_quantity'] ?? 0)
                        - (int) ($item['reserved_quantity'] ?? 0)
                    );
                    ?>

                    <a
                        href="<?= e($base) ?>/listing/<?= e($item['id']) ?>"
                        class="seller-product-card"
                    >

                        <!-- PRODUCT IMAGE -->
                        <div class="seller-product-image">

                            <?php if ($image !== ''): ?>

                                <img
                                    src="<?= e($image) ?>"
                                    alt="<?= e($item['title']) ?>"
                                    loading="lazy"
                                >

                            <?php else: ?>

                                <div class="seller-product-no-image">
                                    <i data-lucide="image"></i>
                                    <span>No image</span>
                                </div>

                            <?php endif; ?>

                            <span class="seller-product-type">
                                <?= $listingType === 'stock' ? 'Stock' : 'Used' ?>
                            </span>

                        </div>

                        <!-- PRODUCT DETAILS -->
                        <div class="seller-product-content">

                            <h3>
                                <?= e($item['title']) ?>
                            </h3>

                            <?php if (!empty($item['category_name'])): ?>

                                <span class="seller-product-category">
                                    <?= e($item['category_name']) ?>
                                </span>

                            <?php endif; ?>

                            <strong class="seller-product-price">
                                <?= e($formatPrice($item['price'])) ?>
                            </strong>

                            <div class="seller-product-meta">

                                <?php if ($listingType === 'stock'): ?>

                                    <span>
                                        <?= $availableStock ?> available
                                    </span>

                                <?php elseif ($condition !== ''): ?>

                                    <span>
                                        <?= e(
                                            ucwords(
                                                str_replace('_', ' ', $condition)
                                            )
                                        ) ?>
                                    </span>

                                <?php endif; ?>

                                <?php if (!empty($item['location'])): ?>

                                    <span>
                                        <i data-lucide="map-pin"></i>
                                        <?= e($item['location']) ?>
                                    </span>

                                <?php endif; ?>

                            </div>

                        </div>

                    </a>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <!-- EMPTY LISTINGS -->
            <div class="seller-empty-state">

                <div class="seller-empty-icon">
                    <i data-lucide="package-open"></i>
                </div>

                <h3>No active listings yet</h3>

                <p>
                    This seller hasn't listed any products for sale.
                </p>

            </div>

        <?php endif; ?>

    </section>

</div>
