
<?php
$base = '/unihub-php';
$products = $products ?? [];

function wishlistImage(?string $path): string
{
    if (!$path) {
        return '/unihub-php/assets/images/placeholder.png';
    }

    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }

    return '/unihub-php/' . ltrim($path, '/');
}
?>

<div class="wishlist-page">
    <div class="wishlist-container">

        <div class="wishlist-header">
            <div>
                <span class="wishlist-eyebrow">YOUR COLLECTION</span>
                <h1>My Wishlist</h1>
                <p>Products you've saved for later.</p>
            </div>

            <span class="wishlist-count">
                <?= count($products) ?> Saved
            </span>
        </div>

        <?php if (empty($products)): ?>

            <div class="wishlist-empty">
                <div class="wishlist-empty-icon">
                    <i class="fa-regular fa-heart"></i>
                </div>

                <h2>Your wishlist is empty</h2>

                <p>
                    Save products that you like and they will appear here.
                </p>

                <a href="<?= $base ?>/marketplace" class="wishlist-browse-btn">
                    Explore Marketplace
                </a>
            </div>

        <?php else: ?>

            <div class="wishlist-grid">

                <?php foreach ($products as $product): ?>

                    <?php
                    $availableStock = max(
                        0,
                        (int) $product['stock_quantity']
                        - (int) $product['reserved_quantity']
                    );

                    $isAvailable = $product['status'] === 'active'
                        && (
                            $product['listing_type'] !== 'stock'
                            || $availableStock > 0
                        );
                    ?>

                    <article class="wishlist-card">

                        <a
                            href="<?= $base ?>/product/<?= htmlspecialchars($product['id']) ?>"
                            class="wishlist-product-image"
                        >
                            <img
                                src="<?= htmlspecialchars(wishlistImage($product['image_path'])) ?>"
                                alt="<?= htmlspecialchars($product['title']) ?>"
                            >

                            <?php if (!$isAvailable): ?>
                                <span class="wishlist-unavailable">
                                    Unavailable
                                </span>
                            <?php endif; ?>
                        </a>

                        <div class="wishlist-card-content">

                            <div class="wishlist-card-category">
                                <?= htmlspecialchars($product['category_name'] ?? 'Others') ?>
                            </div>

                            <a
                                href="<?= $base ?>/product/<?= htmlspecialchars($product['id']) ?>"
                                class="wishlist-product-title"
                            >
                                <?= htmlspecialchars($product['title']) ?>
                            </a>

                            <div class="wishlist-product-price">
                                RM<?= number_format((float) $product['price'], 2) ?>
                            </div>

                            <div class="wishlist-seller">
                                <i class="fa-regular fa-user"></i>
                                <?= htmlspecialchars($product['seller_name'] ?? 'UniHub Seller') ?>
                            </div>

                            <div class="wishlist-card-footer">

                                <span class="<?= $isAvailable ? 'wishlist-available' : 'wishlist-not-available' ?>">
                                    <?= $isAvailable ? 'Available' : 'Unavailable' ?>
                                </span>

                                <form
                                    method="POST"
                                    action="<?= $base ?>/wishlist/remove/<?= htmlspecialchars($product['id']) ?>"
                                    onsubmit="return confirm('Remove this product from your wishlist?')"
                                >
                                    <?= csrf_field() ?>

                                    <button
                                        type="submit"
                                        class="wishlist-remove-btn"
                                        title="Remove from wishlist"
                                    >
                                        <i class="fa-solid fa-heart"></i>
                                        Remove
                                    </button>
                                </form>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div>
</div>
