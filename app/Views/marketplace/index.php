<?php

$base = '/unihub-php';

/*
|--------------------------------------------------------------------------
| View data
|--------------------------------------------------------------------------
| Data utama dihantar oleh MarketplaceController.
| Fallback disediakan supaya view tidak menghasilkan undefined variable.
*/

$type = $type ?? 'products';
$query = $query ?? '';

$filters = $filters ?? [];

$filters = array_merge([
    'category' => '',
    'listing_type' => '',
    'condition' => '',
    'min_price' => '',
    'max_price' => '',
    'sort' => 'newest',
], $filters);

$page = max(1, (int) ($page ?? 1));

$products = $products ?? [];
$sellers = $sellers ?? [];
$categories = $categories ?? [];

$hasMore = $hasMore ?? false;
$error = $error ?? null;
$isAuthenticated = $isAuthenticated ?? false;

$conditionLabels = [
    'new' => 'New',
    'like_new' => 'Like new',
    'good' => 'Good',
    'fair' => 'Fair',
];

$activeFilters =
    $filters['category'] !== '' ||
    $filters['listing_type'] !== '' ||
    $filters['condition'] !== '' ||
    $filters['min_price'] !== '' ||
    $filters['max_price'] !== '' ||
    $query !== '';

$formatPrice = static function ($price): string {
    return 'RM ' . number_format((float) $price, 2);
};

$getImage = static function ($images): ?string {
    if (!is_array($images)) {
        return null;
    }

    foreach ($images as $image) {
        if (is_string($image) && trim($image) !== '') {
            return $image;
        }
    }

    return null;
};

$buildUrl = static function (array $changes = []) use (
    $base,
    $type,
    $query,
    $filters,
    $page
): string {
    $params = [
        'type' => $type,
        'q' => $query,
        'category' => $filters['category'],
        'listing_type' => $filters['listing_type'],
        'condition' => $filters['condition'],
        'min_price' => $filters['min_price'],
        'max_price' => $filters['max_price'],
        'sort' => $filters['sort'],
        'page' => $page,
    ];

    foreach ($changes as $key => $value) {
        $params[$key] = $value;
    }

    $params = array_filter(
        $params,
        static fn ($value) => $value !== '' && $value !== null
    );

    return $base . '/marketplace?' . http_build_query($params);
};

?>

<main class="marketplace-page">
    <div class="marketplace-container">

        <!-- PAGE HEADING -->
        <section class="marketplace-heading">
            <div>
                <span class="marketplace-eyebrow">
                    <i data-lucide="shopping-bag"></i>
                    UNIHUB MARKETPLACE
                </span>

                <h1>
                    <?= $type === 'sellers'
                        ? 'Discover your campus sellers.'
                        : 'Find something you love.' ?>
                </h1>

                <p>
                    <?= $type === 'sellers'
                        ? 'Connect with shops and students in your campus community.'
                        : 'Discover products from students in your campus community.' ?>
                </p>
            </div>

            <div class="marketplace-heading-note">
                <i data-lucide="package"></i>
                <span>Made for students</span>
            </div>
        </section>


        <!-- PRODUCT / SELLER SWITCH -->
        <nav class="marketplace-tabs" aria-label="Marketplace type">
            <a
                href="<?= e($buildUrl(['type' => 'products', 'page' => 1])) ?>"
                class="<?= $type === 'products' ? 'active' : '' ?>"
            >
                <i data-lucide="package"></i>
                Products
            </a>

            <a
                href="<?= e($buildUrl(['type' => 'sellers', 'page' => 1])) ?>"
                class="<?= $type === 'sellers' ? 'active' : '' ?>"
            >
                <i data-lucide="store"></i>
                Sellers
            </a>
        </nav>


        <!-- SEARCH -->
        <form
            action="<?= e($base) ?>/marketplace"
            method="GET"
            class="marketplace-search"
        >
            <input type="hidden" name="type" value="<?= e($type) ?>">

            <?php if ($type === 'products'): ?>

                <input
                    type="hidden"
                    name="category"
                    value="<?= e($filters['category'] ?? '') ?>"
                >

                <input
                    type="hidden"
                    name="listing_type"
                    value="<?= e($filters['listing_type'] ?? '') ?>"
                >

                <input
                    type="hidden"
                    name="condition"
                    value="<?= e($filters['condition'] ?? '') ?>"
                >

                <input
                    type="hidden"
                    name="min_price"
                    value="<?= e($filters['min_price'] ?? '') ?>"
                >

                <input
                    type="hidden"
                    name="max_price"
                    value="<?= e($filters['max_price'] ?? '') ?>"
                >

                <input
                    type="hidden"
                    name="sort"
                    value="<?= e($filters['sort'] ?? 'newest') ?>"
                >

            <?php endif; ?>

            <i data-lucide="search"></i>

            <input
                type="search"
                name="q"
                value="<?= e($query) ?>"
                placeholder="<?= $type === 'sellers'
                    ? 'Search seller or shop name...'
                    : 'Search products...' ?>"
                aria-label="Search marketplace"
            >

            <button type="submit" class="marketplace-search-button">
                Search
            </button>
        </form>

        <?php if ($error): ?>
            <div class="marketplace-alert">
                <i data-lucide="alert-circle"></i>
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>


        <?php if ($type === 'products'): ?>

            <div class="marketplace-layout">

                <!-- FILTER SIDEBAR -->
                <aside class="marketplace-sidebar">

                    <div class="filter-heading">
                        <div>
                            <i data-lucide="sliders-horizontal"></i>
                            <strong>Filters</strong>
                        </div>

                        <?php if ($activeFilters): ?>
                            <a href="<?= e($base) ?>/marketplace?type=products">
                                Clear all
                            </a>
                        <?php endif; ?>
                    </div>

                    <form
                        action="<?= e($base) ?>/marketplace"
                        method="GET"
                        class="marketplace-filter-form"
                    >
                        <input type="hidden" name="type" value="products">

                        <?php if ($query !== ''): ?>
                            <input
                                type="hidden"
                                name="q"
                                value="<?= e($query) ?>"
                            >
                        <?php endif; ?>

                        <div class="filter-group">
                            <h3>Categories</h3>

                            <label class="filter-category">
                                <input
                                    type="radio"
                                    name="category"
                                    value=""
                                    <?= ($filters['category'] ?? '') === ''
                                        ? 'checked'
                                        : '' ?>
                                >
                                <span>All categories</span>
                            </label>

                            <?php foreach ($categories as $category): ?>
                                <label class="filter-category">
                                    <input
                                        type="radio"
                                        name="category"
                                        value="<?= e($category['id']) ?>"
                                        <?= (string) ($filters['category'] ?? '') === (string) $category['id']
                                            ? 'checked'
                                            : '' ?>
                                    >
                                    <span><?= e($category['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <div class="filter-group">
                            <h3>Listing type</h3>

                            <label class="filter-option">
                                <input
                                    type="radio"
                                    name="listing_type"
                                    value=""
                                    <?= ($filters['listing_type'] ?? '') === ''
                                        ? 'checked'
                                        : '' ?>
                                >
                                <span>All types</span>
                            </label>

                            <label class="filter-option">
                                <input
                                    type="radio"
                                    name="listing_type"
                                    value="used"
                                    <?= ($filters['listing_type'] ?? '') === 'used'
                                        ? 'checked'
                                        : '' ?>
                                >
                                <span>Used</span>
                            </label>

                            <label class="filter-option">
                                <input
                                    type="radio"
                                    name="listing_type"
                                    value="stock"
                                    <?= ($filters['listing_type'] ?? '') === 'stock'
                                        ? 'checked'
                                        : '' ?>
                                >
                                <span>Stock</span>
                            </label>
                        </div>

                        <div class="filter-group">
                            <h3>Condition</h3>

                            <?php foreach ($conditionLabels as $value => $label): ?>
                                <label class="filter-option">
                                    <input
                                        type="radio"
                                        name="condition"
                                        value="<?= e($value) ?>"
                                        <?= ($filters['condition'] ?? '') === $value
                                            ? 'checked'
                                            : '' ?>
                                    >
                                    <span><?= e($label) ?></span>
                                </label>
                            <?php endforeach; ?>

                            <label class="filter-option">
                                <input
                                    type="radio"
                                    name="condition"
                                    value=""
                                    <?= ($filters['condition'] ?? '') === ''
                                        ? 'checked'
                                        : '' ?>
                                >
                                <span>Any condition</span>
                            </label>
                        </div>


                        <div class="filter-group">
                            <h3>Price range (RM)</h3>

                            <div class="price-inputs">
                                <input
                                    type="number"
                                    name="min_price"
                                    min="0"
                                    step="0.01"
                                    placeholder="Min"
                                    value="<?= e($filters['min_price'] ?? '') ?>"
                                >

                                <span>–</span>

                                <input
                                    type="number"
                                    name="max_price"
                                    min="0"
                                    step="0.01"
                                    placeholder="Max"
                                    value="<?= e($filters['max_price'] ?? '') ?>"
                                >
                            </div>
                        </div>


                        <button type="submit" class="apply-filter-button">
                            Apply filters
                        </button>
                    </form>
                </aside>


                <!-- PRODUCT RESULTS -->
                <section class="marketplace-results">

                    <div class="results-toolbar">
                        <div>
                            <h2>Explore products</h2>
                            <p>Find your next great deal.</p>
                        </div>

                        <form
                            action="<?= e($base) ?>/marketplace"
                            method="GET"
                        >
                            <input type="hidden" name="type" value="products">

                            <?php if ($query !== ''): ?>
                                <input
                                    type="hidden"
                                    name="q"
                                    value="<?= e($query) ?>"
                                >
                            <?php endif; ?>

                            <input
                                type="hidden"
                                name="category"
                                value="<?= e($filters['category'] ?? '') ?>"
                            >

                            <input
                                type="hidden"
                                name="condition"
                                value="<?= e($filters['condition'] ?? '') ?>"
                            >

                            <input
                                type="hidden"
                                name="min_price"
                                value="<?= e($filters['min_price'] ?? '') ?>"
                            >

                            <input
                                type="hidden"
                                name="max_price"
                                value="<?= e($filters['max_price'] ?? '') ?>"
                            >
                            
                            <input
                                type="hidden"
                                name="listing_type"
                                value="<?= e($filters['listing_type'] ?? '') ?>"
                            >

                            <select name="sort" onchange="this.form.submit()">
                                <option
                                    value="newest"
                                    <?= ($filters['sort'] ?? 'newest') === 'newest' ? 'selected' : '' ?>
                                >
                                    Newest first
                                </option>

                                <option
                                    value="price_asc"
                                    <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>
                                >
                                    Price: low to high
                                </option>

                                <option
                                    value="price_desc"
                                    <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>
                                >
                                    Price: high to low
                                </option>
                            </select>
                        </form>
                    </div>


                    <?php if (empty($products)): ?>

                        <div class="marketplace-empty">
                            <div class="empty-icon">
                                <i data-lucide="shopping-bag"></i>
                            </div>

                            <h3>No products found</h3>

                            <p>
                                Try another search or adjust your filters
                                to discover more products.
                            </p>

                            <a href="<?= e($base) ?>/marketplace?type=products">
                                Clear filters
                            </a>
                        </div>

                    <?php else: ?>

                        <div class="product-grid">

                            <?php foreach ($products as $product): ?>
                                <?php
                                $cover = $getImage(
                                    $product['thumbnail_images'] ?? []
                                ) ?? $getImage($product['images'] ?? []);

                                $availableStock = max(
                                    0,
                                    (int) $product['stock_quantity'] -
                                    (int) $product['reserved_quantity']
                                );

                                $seller = $product['seller'] ?? null;

                                $sellerName = $seller['full_name']
                                    ?? 'UniHub Seller';

                                $ratingAverage = (float) (
                                    $product['seller_rating_average'] ?? 0
                                );

                                $reviewCount = (int) (
                                    $product['seller_review_count'] ?? 0
                                );
                                ?>

                                <a
                                    href="<?= e($base) ?>/listing/<?= e($product['id']) ?>"
                                    class="web-product-card"
                                >

                                    <div class="web-product-image">
                                        <?php if ($cover): ?>
                                            <img
                                                src="<?= e($cover) ?>"
                                                alt="<?= e($product['title']) ?>"
                                                loading="lazy"
                                            >
                                        <?php else: ?>
                                            <div class="product-no-image">
                                                <i data-lucide="package"></i>
                                                <span>No image</span>
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($product['listing_type'] === 'stock'): ?>
                                            <span class="product-stock-badge">
                                                <?= $availableStock ?> available
                                            </span>
                                        <?php endif; ?>
                                    </div>


                                    <div class="web-product-content">

                                        <h3 class="web-product-title">
                                            <?= e($product['title']) ?>
                                        </h3>

                                        <strong class="web-product-price">
                                            <?= e($formatPrice($product['price'])) ?>
                                        </strong>

                                        <div class="web-product-rating">
                                            <i data-lucide="star"></i>

                                            <span>
                                                <?php if ($reviewCount > 0): ?>
                                                    <?= number_format($ratingAverage, 1) ?>
                                                    (<?= $reviewCount ?>)
                                                <?php else: ?>
                                                    No reviews
                                                <?php endif; ?>
                                            </span>
                                        </div>


                                        <div class="web-product-meta">
                                            <span>
                                                <?= e(
                                                    $conditionLabels[$product['condition']]
                                                    ?? $product['condition']
                                                ) ?>
                                            </span>

                                            <span>
                                                <?= $product['listing_type'] === 'stock'
                                                    ? $availableStock . ' available'
                                                    : 'One-off' ?>
                                            </span>
                                        </div>


                                        <div class="web-product-seller">
                                            <span class="seller-avatar">
                                                <?= e(
                                                    strtoupper(substr($sellerName, 0, 1))
                                                ) ?>
                                            </span>

                                            <span class="seller-name">
                                                <?= e($sellerName) ?>
                                            </span>

                                            <?php if (!empty($seller['is_student_verified'])): ?>
                                                <i
                                                    data-lucide="badge-check"
                                                    class="verified-icon"
                                                    title="Verified student"
                                                ></i>
                                            <?php endif; ?>
                                        </div>


                                        <div class="web-product-location">
                                            <i data-lucide="map-pin"></i>

                                            <span>
                                                <?= e(
                                                    $product['location']
                                                    ?: 'Location unavailable'
                                                ) ?>
                                            </span>
                                        </div>

                                    </div>
                                </a>

                            <?php endforeach; ?>

                        </div>


                        <?php if ($hasMore): ?>
                            <div class="load-more-wrap">
                                <a
                                    class="load-more-button"
                                    href="<?= e($buildUrl([
                                        'page' => $page + 1,
                                    ])) ?>"
                                >
                                    Load more products
                                    <i data-lucide="arrow-right"></i>
                                </a>
                            </div>
                        <?php endif; ?>

                    <?php endif; ?>

                </section>
            </div>


        <?php else: ?>

            
            <!-- SELLER RESULTS -->
            <section class="seller-search-results">

                <div class="results-toolbar">
                    <div>
                        <h2>
                            <?= $query !== ''
                                ? 'Search results for sellers'
                                : 'Discover campus sellers' ?>
                        </h2>

                        <p>
                            Find students and shops in your campus community.
                        </p>
                    </div>
                </div>

                <?php if (empty($sellers)): ?>

                    <div class="marketplace-empty">

                        <div class="empty-icon">
                            <i data-lucide="store"></i>
                        </div>

                        <h3>
                            <?= $query !== ''
                                ? 'No sellers found'
                                : 'No sellers available yet' ?>
                        </h3>

                        <p>
                            <?= $query !== ''
                                ? 'Try another seller name or username.'
                                : 'Check back later to discover campus sellers.' ?>
                        </p>

                        <?php if ($query !== ''): ?>
                            <a href="<?= e($base) ?>/marketplace?type=sellers">
                                Clear search
                            </a>
                        <?php endif; ?>

                    </div>

                <?php else: ?>

                    <div class="seller-search-grid">

                        <?php foreach ($sellers as $seller): ?>

                            <?php
                            $sellerName = $seller['full_name']
                                ?: ($seller['username'] ?: 'UniHub Seller');

                            $avatar = $seller['avatar_url'] ?? null;
                            ?>

                            <a
                                href="<?= e($base) ?>/seller/<?= e($seller['id']) ?>"
                                class="seller-search-card seller-search-card-link"
                            >

                                <?php if ($avatar): ?>

                                    <img
                                        src="<?= e($avatar) ?>"
                                        alt="<?= e($sellerName) ?>"
                                        loading="lazy"
                                    >

                                <?php else: ?>

                                    <div class="seller-search-avatar">
                                        <?= e(strtoupper(substr($sellerName, 0, 1))) ?>
                                    </div>

                                <?php endif; ?>

                                <div class="seller-search-info">

                                    <div class="seller-search-name">

                                        <strong>
                                            <?= e($sellerName) ?>
                                        </strong>

                                        <?php if (!empty($seller['is_student_verified'])): ?>
                                            <i
                                                data-lucide="badge-check"
                                                title="Verified student"
                                            ></i>
                                        <?php endif; ?>

                                    </div>

                                    <?php if (!empty($seller['username'])): ?>
                                        <p>
                                            @<?= e($seller['username']) ?>
                                        </p>
                                    <?php endif; ?>

                                    <span class="seller-search-listing-count">
                                        <i data-lucide="package"></i>

                                        <?= (int) $seller['active_listing_count'] ?>
                                        active listings
                                    </span>

                                    <span class="seller-search-rating">
                                        <i data-lucide="star"></i>

                                        <?php if ((int) ($seller['review_count'] ?? 0) > 0): ?>

                                            <?= number_format((float) $seller['average_rating'], 1) ?>

                                            (<?= (int) $seller['review_count'] ?> reviews)

                                        <?php else: ?>

                                            No reviews yet

                                        <?php endif; ?>
                                    </span>

                                    <?php if (!empty($seller['university'])): ?>
                                        <span>
                                            <?= e($seller['university']) ?>
                                        </span>
                                    <?php endif; ?>

                                </div>

                                <span class="seller-card-view">
                                    View profile
                                    <i data-lucide="arrow-up-right"></i>
                                </span>

                            </a>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </section>

        <?php endif; ?>

    </div>
</main>
