
<?php

$base = '/unihub-php';

$escape = static fn ($value) => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$listingType = $listing['listing_type'] ?? 'used';
$condition = $listing['condition_type'] ?? 'good';

$conditionLabels = [
    'new' => 'Brand New',
    'like_new' => 'Like New',
    'good' => 'Good',
    'fair' => 'Fair',
];

?>

<main class="sell-page edit-listing-page">

    <div class="sell-heading">
        <span class="sell-eyebrow">SELLER CENTRE</span>
        <h1>Edit Listing</h1>
        <p>Update your product information and manage its photos.</p>
    </div>

    <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="sell-alert sell-alert-error">
            <?= $escape($_SESSION['flash_error']) ?>
        </div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <form
        action="<?= $base ?>/my-listings/update"
        method="POST"
        enctype="multipart/form-data"
        class="sell-form"
    >

        <?= csrf_field() ?>

        <input
            type="hidden"
            name="listing_id"
            value="<?= $escape($listing['id']) ?>"
        >

        <section class="sell-form-section">
            <div class="sell-section-heading">
                <h2>Product Information</h2>
                <p>Provide accurate details about your product.</p>
            </div>

            <div class="form-group">
                <label for="title">Product Title</label>
                <input
                    type="text"
                    id="title"
                    name="title"
                    maxlength="180"
                    value="<?= $escape($listing['title']) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea
                    id="description"
                    name="description"
                    rows="6"
                    maxlength="10000"
                    required
                ><?= $escape($listing['description']) ?></textarea>
            </div>

            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required>
                    <option value="">Select a category</option>

                    <?php foreach ($categories as $category): ?>
                        <option
                            value="<?= $escape($category['id']) ?>"
                            <?= $listing['category_id'] === $category['id'] ? 'selected' : '' ?>
                        >
                            <?= $escape($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="price">Price (RM)</label>
                <input
                    type="number"
                    id="price"
                    name="price"
                    min="0.01"
                    max="99999999.99"
                    step="0.01"
                    value="<?= $escape($listing['price']) ?>"
                    required
                >
            </div>
        </section>

        <section class="sell-form-section">
            <div class="sell-section-heading">
                <h2>Listing Details</h2>
                <p>Manage the type and condition of your listing.</p>
            </div>

            <div class="form-group">
                <label for="listing_type">Listing Type</label>
                <select id="listing_type" name="listing_type" required>
                    <option value="used" <?= $listingType === 'used' ? 'selected' : '' ?>>
                        Used Item
                    </option>
                    <option value="stock" <?= $listingType === 'stock' ? 'selected' : '' ?>>
                        Stock Product
                    </option>
                </select>
            </div>

            <div class="form-group">
                <label for="condition_type">Condition</label>
                <select id="condition_type" name="condition_type" required>
                    <?php foreach ($conditionLabels as $value => $label): ?>
                        <option
                            value="<?= $escape($value) ?>"
                            <?= $condition === $value ? 'selected' : '' ?>
                        >
                            <?= $escape($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div
                class="form-group"
                id="stock-quantity-group"
                <?= $listingType === 'used' ? 'hidden' : '' ?>
            >
                <label for="stock_quantity">Stock Quantity</label>
                <input
                    type="number"
                    id="stock_quantity"
                    name="stock_quantity"
                    min="<?= max(1, (int) $listing['reserved_quantity']) ?>"
                    max="100000"
                    value="<?= $escape($listing['stock_quantity']) ?>"
                >
                <small>
                    Reserved quantity:
                    <?= (int) $listing['reserved_quantity'] ?>
                </small>
            </div>

            <div class="form-group">
                <label for="location">Location</label>
                <input
                    type="text"
                    id="location"
                    name="location"
                    maxlength="150"
                    value="<?= $escape($listing['location']) ?>"
                    placeholder="e.g. UiTM Machang"
                >
            </div>
        </section>

        <section class="sell-form-section">
            <div class="sell-section-heading">
                <h2>Product Images</h2>
                <p>Keep existing photos, remove unwanted ones or upload new photos.</p>
            </div>

            <?php if (!empty($images)): ?>
                <div class="edit-existing-images">
                    <?php foreach ($images as $image): ?>
                        <label class="edit-image-item">
                            <?php
                            $imagePath = $image['image_path'] ?? '';

                            $imageUrl = preg_match('/^https?:\/\//i', $imagePath)
                                ? $imagePath
                                : $base . '/' . ltrim($imagePath, '/');
                            ?>

                            <img
                                src="<?= $escape($imageUrl) ?>"
                                alt="Product image"
                            >

                            <span class="edit-image-remove">
                                <input
                                    type="checkbox"
                                    name="remove_image_ids[]"
                                    value="<?= $escape($image['id']) ?>"
                                >
                                Remove
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label for="images">Add New Images</label>
                <input
                    type="file"
                    id="images"
                    name="images[]"
                    accept="image/jpeg,image/png,image/webp"
                    multiple
                >
                <small>
                    Maximum 5 images in total, 5MB per image.
                    You do not need to upload again if keeping existing photos.
                </small>
            </div>

            <div id="new-image-preview" class="sell-image-preview"></div>
        </section>

        <div class="sell-form-actions">
            <a href="<?= $base ?>/my-listings" class="button button-secondary">
                Cancel
            </a>

            <button type="submit" class="button button-primary">
                <i data-lucide="save"></i>
                Save Changes
            </button>
        </div>

    </form>

</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const listingType = document.getElementById('listing_type');
    const stockGroup = document.getElementById('stock-quantity-group');
    const stockInput = document.getElementById('stock_quantity');

    function updateStockField() {
        const isStock = listingType.value === 'stock';

        stockGroup.hidden = !isStock;
        stockInput.disabled = !isStock;
        stockInput.required = isStock;
    }

    listingType.addEventListener('change', updateStockField);
    updateStockField();

    const imageInput = document.getElementById('images');
    const preview = document.getElementById('new-image-preview');

    imageInput.addEventListener('change', function () {
        preview.innerHTML = '';

        const files = Array.from(imageInput.files || []);

        files.forEach(function (file) {
            const image = document.createElement('img');
            image.src = URL.createObjectURL(file);
            image.alt = 'New product image preview';
            preview.appendChild(image);
        });
    });
});
</script>
