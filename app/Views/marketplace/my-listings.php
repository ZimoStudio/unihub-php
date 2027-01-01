
<?php

$escape = static fn ($value) => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$base = '/unihub-php';

$statusLabels = [
    'active' => 'Active',
    'hidden' => 'Hidden',
    'sold' => 'Sold',
    'archived' => 'Archived',
];

?>

<main class="my-listings-page">

    <div class="my-listings-heading">
        <div>
            <span class="sell-eyebrow">SELLER CENTRE</span>
            <h1>My Listings</h1>
            <p>Manage and keep track of the products you have listed.</p>
        </div>

        <a href="<?= $base ?>/sell" class="button button-primary">
            <i data-lucide="plus"></i>
            Sell an Item
        </a>
    </div>

    <div class="my-listings-summary">
        <div>
            <span>Total Listings</span>
            <strong><?= count($listings) ?></strong>
        </div>

        <div>
            <span>Active Listings</span>
            <strong>
                <?= count(array_filter(
                    $listings,
                    fn ($item) => $item['status'] === 'active'
                )) ?>
            </strong>
        </div>

        <div>
            <span>Sold Items</span>
            <strong>
                <?= count(array_filter(
                    $listings,
                    fn ($item) => $item['status'] === 'sold'
                )) ?>
            </strong>
        </div>
    </div>

    <?php if (empty($listings)): ?>

        <section class="my-listings-empty">
            <div class="empty-icon">
                <i data-lucide="package-open"></i>
            </div>

            <h2>No listings yet</h2>

            <p>
                You haven't listed any products.
                Start selling to the UniHub student community.
            </p>

            <a href="<?= $base ?>/sell" class="button button-primary">
                Create Your First Listing
            </a>
        </section>

    <?php else: ?>

        <div class="my-listings-list">

            <?php foreach ($listings as $item): ?>

                <?php
                $imagePath = trim((string) ($item['image_path'] ?? ''));

                if ($imagePath !== '') {
                    $imageUrl = preg_match('#^https?://#i', $imagePath)
                        ? $imagePath
                        : $base . '/' . ltrim($imagePath, '/');
                } else {
                    $imageUrl = null;
                }
                ?>

                <article class="my-listing-card">

                    <div class="my-listing-image">
                        <?php if ($imageUrl): ?>
                            <img
                                src="<?= $escape($imageUrl) ?>"
                                alt="<?= $escape($item['title']) ?>"
                            >
                        <?php else: ?>
                            <div class="my-listing-no-image">
                                <i data-lucide="image"></i>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="my-listing-content">

                        <div class="my-listing-topline">
                            <span class="my-listing-category">
                                <?= $escape($item['category_name']) ?>
                            </span>

                            <span class="listing-status status-<?= $escape($item['status']) ?>">
                                <?= $escape(
                                    $statusLabels[$item['status']] ?? $item['status']
                                ) ?>
                            </span>
                        </div>

                        <h2><?= $escape($item['title']) ?></h2>

                        <strong class="my-listing-price">
                            RM <?= number_format((float) $item['price'], 2) ?>
                        </strong>

                        <div class="my-listing-meta">
                            <span>
                                <?= $item['listing_type'] === 'stock'
                                    ? 'Stock Product'
                                    : 'Used Item' ?>
                            </span>

                            <?php if ($item['listing_type'] === 'stock'): ?>
                                <span>
                                    <?= max(
                                        0,
                                        (int) $item['stock_quantity'] -
                                        (int) $item['reserved_quantity']
                                    ) ?>
                                    available
                                </span>
                            <?php endif; ?>

                            <span>
                                <?= date(
                                    'd M Y',
                                    strtotime($item['created_at'])
                                ) ?>
                            </span>
                        </div>

                        <div class="my-listing-actions">

                            <?php if (in_array($item['status'], ['active', 'hidden'], true)): ?>

                                <a
                                    href="<?= $base ?>/my-listings/edit?id=<?= urlencode($item['id']) ?>"
                                    class="listing-edit-button"
                                >
                                    <i data-lucide="pencil"></i>
                                    Edit
                                </a>

                                <form
                                    action="<?= $base ?>/my-listings/archive"
                                    method="POST"
                                    onsubmit="return confirm('Archive this listing?');"
                                >
                                    <?= csrf_field() ?>

                                    <input
                                        type="hidden"
                                        name="listing_id"
                                        value="<?= $escape($item['id']) ?>"
                                    >

                                    <button type="submit" class="listing-archive-button">
                                        <i data-lucide="archive"></i>
                                        Archive
                                    </button>
                                </form>

                            
                            <?php elseif ($item['status'] === 'archived'): ?>

                                <a
                                    href="<?= $base ?>/my-listings/edit?id=<?= urlencode($item['id']) ?>"
                                    class="listing-edit-button"
                                >
                                    <i data-lucide="pencil"></i>
                                    Edit
                                </a>

                                <form
                                    action="<?= $base ?>/my-listings/unarchive"
                                    method="POST"
                                    onsubmit="return confirm('Restore this listing to Active?');"
                                >
                                    <?= csrf_field() ?>

                                    <input
                                        type="hidden"
                                        name="listing_id"
                                        value="<?= $escape($item['id']) ?>"
                                    >

                                    <button type="submit" class="listing-edit-button">
                                        <i data-lucide="archive-restore"></i>
                                        Unarchive
                                    </button>
                                </form>

                                <form
                                    action="<?= $base ?>/my-listings/delete"
                                    method="POST"
                                    onsubmit="return confirm('Permanently delete this archived listing? This action cannot be undone.');"
                                >
                                    <?= csrf_field() ?>

                                    <input
                                        type="hidden"
                                        name="listing_id"
                                        value="<?= $escape($item['id']) ?>"
                                    >

                                    <button type="submit" class="listing-archive-button">
                                        <i data-lucide="trash-2"></i>
                                        Delete
                                    </button>
                                </form>

                            <?php elseif ($item['status'] === 'sold'): ?>


                                <span class="my-listing-sold-label">
                                    <i data-lucide="check-circle"></i>
                                    Item Sold
                                </span>

                            <?php endif; ?>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>
