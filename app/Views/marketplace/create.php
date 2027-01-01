
<?php

$base = '/unihub-php';

$oldInput = is_array($oldInput ?? null) ? $oldInput : [];

$old = static fn ($key, $default = '') => htmlspecialchars(
    (string) ($oldInput[$key] ?? $default),
    ENT_QUOTES,
    'UTF-8'
);

$escape = static fn ($value) => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

$selectedListingType = $oldInput['listing_type'] ?? 'used';
$selectedCondition = $oldInput['condition_type'] ?? 'good';
$selectedCategory = (string) ($oldInput['category_id'] ?? '');

?>

<main class="sell-page">

    <div class="sell-heading">
        <span class="sell-eyebrow">UNIHUB MARKETPLACE</span>
        <h1>Sell an Item</h1>
        <p>Share your products with the student community.</p>
    </div>

    <form
        action="<?= $base ?>/sell"
        method="POST"
        enctype="multipart/form-data"
        class="sell-form"
    >

        <?= csrf_field() ?>

        <!-- PRODUCT INFORMATION -->
        <section class="sell-section">

            <h2>Product Information</h2>

            <p class="sell-section-description">
                Tell buyers what you are selling.
            </p>

            <div class="sell-field">
                <label for="title">Product Name *</label>

                <input
                    type="text"
                    id="title"
                    name="title"
                    maxlength="180"
                    placeholder="e.g. Logitech Wireless Mouse"
                    value="<?= $old('title') ?>"
                    required
                >
            </div>

            <div class="sell-field">
                <label for="description">Description *</label>

                <textarea
                    id="description"
                    name="description"
                    rows="6"
                    maxlength="10000"
                    placeholder="Describe your product, its features and other important details..."
                    required
                ><?= $old('description') ?></textarea>
            </div>

            <div class="sell-field">
                <label for="category_id">Category *</label>

                <select
                    id="category_id"
                    name="category_id"
                    required
                >
                    <option value="">Select a category</option>

                    <?php foreach ($categories as $category): ?>

                        <option
                            value="<?= $escape($category['id']) ?>"
                            <?= $selectedCategory === (string) $category['id']
                                ? 'selected'
                                : '' ?>
                        >
                            <?= $escape($category['name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

        </section>


        <!-- PRODUCT DETAILS -->
        <section class="sell-section">

            <h2>Product Details</h2>

            <p class="sell-section-description">
                Set the price and condition of your product.
            </p>

            <div class="sell-field">
                <label for="price">Price (RM) *</label>

                <input
                    type="number"
                    id="price"
                    name="price"
                    min="0.01"
                    max="99999999.99"
                    step="0.01"
                    placeholder="0.00"
                    value="<?= $old('price') ?>"
                    required
                >
            </div>

            <div class="sell-field">
                <label for="listing_type">Listing Type *</label>

                <select
                    id="listing_type"
                    name="listing_type"
                    required
                >
                    <option
                        value="used"
                        <?= $selectedListingType === 'used' ? 'selected' : '' ?>
                    >
                        Used - One-off item
                    </option>

                    <option
                        value="stock"
                        <?= $selectedListingType === 'stock' ? 'selected' : '' ?>
                    >
                        Stock - Repeat purchase
                    </option>
                </select>
            </div>

            <div class="sell-field">
                <label for="condition_type">Condition *</label>

                <select
                    id="condition_type"
                    name="condition_type"
                    required
                >
                    <option
                        value="new"
                        <?= $selectedCondition === 'new' ? 'selected' : '' ?>
                    >
                        Brand New
                    </option>

                    <option
                        value="like_new"
                        <?= $selectedCondition === 'like_new' ? 'selected' : '' ?>
                    >
                        Like New
                    </option>

                    <option
                        value="good"
                        <?= $selectedCondition === 'good' ? 'selected' : '' ?>
                    >
                        Good
                    </option>

                    <option
                        value="fair"
                        <?= $selectedCondition === 'fair' ? 'selected' : '' ?>
                    >
                        Fair
                    </option>
                </select>
            </div>

            <div
                class="sell-field"
                id="stock-field"
                <?= $selectedListingType !== 'stock' ? 'hidden' : '' ?>
            >
                <label for="stock_quantity">
                    Available Quantity *
                </label>

                <input
                    type="number"
                    id="stock_quantity"
                    name="stock_quantity"
                    min="1"
                    max="100000"
                    value="<?= $old('stock_quantity', '1') ?>"
                >
            </div>

            <div class="sell-field">
                <label for="location">Location</label>

                <input
                    type="text"
                    id="location"
                    name="location"
                    maxlength="150"
                    placeholder="e.g. UiTM Machang"
                    value="<?= $old('location') ?>"
                >
            </div>

        </section>


        <!-- PRODUCT IMAGES -->
        <section class="sell-section">

            <h2>Product Images</h2>

            <p class="sell-section-description">
                Upload between 1 and 5 product images.
                Maximum 5MB each.
            </p>

            <div class="sell-field">
                <label for="images">Choose Images *</label>

                <input
                    type="file"
                    id="images"
                    name="images[]"
                    accept="image/jpeg,image/png,image/webp"
                    multiple
                    required
                >

                <small id="image-help">
                    JPG, PNG or WEBP.
                    You may need to select your images again if validation fails.
                </small>
            </div>

            <div
                id="image-preview"
                class="sell-image-preview"
            ></div>

        </section>


        <!-- FORM ACTIONS -->
        <div class="sell-actions">

            <a
                href="<?= $base ?>/marketplace"
                class="button button-secondary"
            >
                Cancel
            </a>

            <button
                type="submit"
                class="button button-primary"
            >
                Publish Listing
            </button>

        </div>

    </form>

</main>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const listingType = document.getElementById('listing_type');
    const stockField = document.getElementById('stock-field');
    const stockInput = document.getElementById('stock_quantity');

    const imageInput = document.getElementById('images');
    const imagePreview = document.getElementById('image-preview');
    const imageHelp = document.getElementById('image-help');

    // STOCK FIELD
    function updateStockField() {

        const isStock = listingType.value === 'stock';

        stockField.hidden = !isStock;
        stockInput.disabled = !isStock;
        stockInput.required = isStock;

        if (!isStock) {
            stockInput.value = 1;
        }
    }

    listingType.addEventListener('change', updateStockField);

    updateStockField();


    // IMAGE PREVIEW
    imageInput.addEventListener('change', function () {

        imagePreview.replaceChildren();

        const files = Array.from(imageInput.files || []);

        if (files.length > 5) {

            imageHelp.textContent = 'Maximum 5 images allowed.';
            imageInput.value = '';

            return;
        }

        imageHelp.textContent = files.length
            ? files.length + ' image(s) selected.'
            : 'JPG, PNG or WEBP.';

        files.forEach(function (file) {

            if (!file.type.startsWith('image/')) {
                return;
            }

            const image = document.createElement('img');
            const url = URL.createObjectURL(file);

            image.src = url;
            image.alt = 'Product preview';

            image.onload = function () {
                URL.revokeObjectURL(url);
            };

            imagePreview.appendChild(image);

        });

    });

});
</script>
