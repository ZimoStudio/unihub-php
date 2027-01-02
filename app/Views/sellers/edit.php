
<?php
$base = '/unihub-php';
$shop = $shop ?? [];
$currentUserId = $_SESSION['auth']['user']['id'] ?? '';

$logoPath = $shop['shop_logo_url'] ?? '';
$coverPath = $shop['shop_cover_url'] ?? '';

$formatShopImage = static function (?string $path) use ($base): string {
    if (!$path) {
        return '';
    }

    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }

    return $base . '/' . ltrim($path, '/');
};

$logoPreview = $formatShopImage($logoPath);
$coverPreview = $formatShopImage($coverPath);

$shopName = trim($shop['shop_name'] ?? '');
$shopDescription = trim($shop['shop_description'] ?? '');
?>

<div class="account-page shop-edit-page">

    <div class="account-heading">
        <div>
            <span class="account-eyebrow">SELLER CENTER</span>
            <h1>Shop Information</h1>
            <p>Build your shop identity and let other students know more about your store.</p>
        </div>

        <div class="shop-heading-actions">

            <?php if ($currentUserId !== ''): ?>
                <a
                    href="<?= e($base) ?>/seller/<?= e($currentUserId) ?>"
                    class="button button-secondary"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    <i data-lucide="external-link"></i>
                    Preview My Shop
                </a>
            <?php endif; ?>

            <a href="<?= e($base) ?>/account" class="button button-secondary">
                Back to Account
            </a>

        </div>
    </div>

    <!-- SHOP APPEARANCE -->

    <section class="account-section shop-branding-section">

        <div class="account-section-heading">
            <h2>Shop Appearance</h2>
            <p>This is a preview of how your shop identity will appear to other students.</p>
        </div>

        <div class="shop-live-preview">

            <div class="shop-live-cover">

                <img
                    id="shopCoverPreview"
                    src="<?= e($coverPreview) ?>"
                    alt="Shop cover preview"
                    <?= !$coverPreview ? 'hidden' : '' ?>
                >

                <div
                    class="shop-cover-placeholder"
                    id="shopCoverPlaceholder"
                    <?= $coverPreview ? 'hidden' : '' ?>
                >
                    <i data-lucide="image"></i>
                    <span>Shop Cover Image</span>
                    <small>Your shop banner will appear here</small>
                </div>

                <span class="shop-preview-label">SHOP COVER</span>

            </div>

            <div class="shop-live-details">

                <div class="shop-live-logo">

                    <img
                        id="shopLogoPreview"
                        src="<?= e($logoPreview) ?>"
                        alt="Shop logo preview"
                        <?= !$logoPreview ? 'hidden' : '' ?>
                    >

                    <div
                        class="shop-logo-placeholder"
                        id="shopLogoPlaceholder"
                        <?= $logoPreview ? 'hidden' : '' ?>
                    >
                        <i data-lucide="store"></i>
                    </div>

                </div>

                <div class="shop-live-text">

                    <span class="shop-preview-label-text">YOUR SHOP</span>

                    <h3 id="shopNamePreview">
                        <?= e($shopName !== '' ? $shopName : 'Your Shop Name') ?>
                    </h3>

                    <p id="shopDescriptionPreview">
                        <?= e($shopDescription !== '' ? $shopDescription : 'Your shop description will appear here.') ?>
                    </p>

                </div>

            </div>

        </div>

        <div class="shop-preview-hint">
            <i data-lucide="info"></i>
            <span>
                Preview updates automatically when you choose an image or edit your shop information.
            </span>
        </div>

    </section>

    <!-- EDIT SHOP FORM -->

    <section class="account-section">

        <div class="account-section-heading">
            <h2>Basic Information</h2>
            <p>Manage the name and description displayed on your seller shop.</p>
        </div>

        <form
            action="<?= e($base) ?>/shop/update"
            method="POST"
            enctype="multipart/form-data"
            class="account-form"
        >

            <?= csrf_field() ?>

            <div class="account-form-grid">

                <div class="form-group account-form-full">

                    <label for="shop_name">Shop Name</label>

                    <input
                        type="text"
                        id="shop_name"
                        name="shop_name"
                        maxlength="100"
                        value="<?= e($shopName) ?>"
                        placeholder="e.g. Zimo's Campus Store"
                    >

                </div>

                <div class="form-group account-form-full">

                    <label for="shop_description">Shop Description</label>

                    <textarea
                        id="shop_description"
                        name="shop_description"
                        rows="5"
                        maxlength="3000"
                        placeholder="Tell students about your shop..."
                    ><?= e($shopDescription) ?></textarea>

                </div>

            </div>

            <!-- SHOP IMAGES -->

            <div class="shop-image-settings">

                <div class="shop-image-settings-heading">
                    <h3>Shop Images</h3>
                    <p>Upload images to make your shop easier to recognise.</p>
                </div>

                <!-- SHOP LOGO -->

                <div class="shop-image-upload-card">

                    <div class="shop-image-upload-info">

                        <div class="shop-image-upload-icon">
                            <i data-lucide="store"></i>
                        </div>

                        <div>
                            <h4>Shop Logo</h4>
                            <p>Your shop's profile picture.</p>
                        </div>

                    </div>

                    <div class="shop-logo-upload-preview">

                        <img
                            id="shopLogoUploadPreview"
                            src="<?= e($logoPreview) ?>"
                            alt="Shop logo preview"
                            <?= !$logoPreview ? 'hidden' : '' ?>
                        >

                        <div
                            id="shopLogoUploadPlaceholder"
                            <?= $logoPreview ? 'hidden' : '' ?>
                        >
                            <i data-lucide="store"></i>
                        </div>

                    </div>

                    <div class="shop-image-upload-control">

                        <label for="shop_logo">Choose Logo</label>

                        <input
                            type="file"
                            id="shop_logo"
                            name="shop_logo"
                            accept="image/jpeg,image/png,image/webp"
                        >

                        <small>JPG, PNG or WEBP. Maximum 5MB.</small>

                        <?php if ($logoPreview): ?>
                            <label class="shop-remove-option">
                                <input
                                    type="checkbox"
                                    name="remove_shop_logo"
                                    value="1"
                                >
                                Remove current logo
                            </label>
                        <?php endif; ?>

                    </div>

                </div>

                <!-- SHOP COVER -->

                <div class="shop-image-upload-card">

                    <div class="shop-image-upload-info">

                        <div class="shop-image-upload-icon">
                            <i data-lucide="image"></i>
                        </div>

                        <div>
                            <h4>Shop Cover</h4>
                            <p>The banner displayed at the top of your shop.</p>
                        </div>

                    </div>

                    <div class="shop-cover-upload-preview">

                        <img
                            id="shopCoverUploadPreview"
                            src="<?= e($coverPreview) ?>"
                            alt="Shop cover preview"
                            <?= !$coverPreview ? 'hidden' : '' ?>
                        >

                        <div
                            id="shopCoverUploadPlaceholder"
                            <?= $coverPreview ? 'hidden' : '' ?>
                        >
                            <i data-lucide="image"></i>
                        </div>

                    </div>

                    <div class="shop-image-upload-control">

                        <label for="shop_cover">Choose Cover Image</label>

                        <input
                            type="file"
                            id="shop_cover"
                            name="shop_cover"
                            accept="image/jpeg,image/png,image/webp"
                        >

                        <small>JPG, PNG or WEBP. Maximum 5MB.</small>

                        <?php if ($coverPreview): ?>
                            <label class="shop-remove-option">
                                <input
                                    type="checkbox"
                                    name="remove_shop_cover"
                                    value="1"
                                >
                                Remove current cover
                            </label>
                        <?php endif; ?>

                    </div>

                </div>

            </div>

            <div class="account-form-actions">

                <button type="submit" class="button button-primary">
                    <i data-lucide="save"></i>
                    Save Shop Information
                </button>

            </div>

        </form>

    </section>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const shopNameInput = document.getElementById('shop_name');
    const shopDescriptionInput = document.getElementById('shop_description');

    const shopNamePreview = document.getElementById('shopNamePreview');
    const shopDescriptionPreview = document.getElementById('shopDescriptionPreview');

    const logoInput = document.getElementById('shop_logo');
    const coverInput = document.getElementById('shop_cover');

    const removeLogoInput = document.querySelector('[name="remove_shop_logo"]');
    const removeCoverInput = document.querySelector('[name="remove_shop_cover"]');

    const defaultShopName = 'Your Shop Name';
    const defaultShopDescription = 'Your shop description will appear here.';

    const allowedTypes = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ];

    // SHOP NAME LIVE PREVIEW

    if (shopNameInput && shopNamePreview) {
        shopNameInput.addEventListener('input', function () {
            shopNamePreview.textContent =
                this.value.trim() || defaultShopName;
        });
    }

    // SHOP DESCRIPTION LIVE PREVIEW

    if (shopDescriptionInput && shopDescriptionPreview) {
        shopDescriptionInput.addEventListener('input', function () {
            shopDescriptionPreview.textContent =
                this.value.trim() || defaultShopDescription;
        });
    }

    // IMAGE PREVIEW HANDLER

    function previewImage(input, previewIds, placeholderIds, removeInput) {

        if (!input) {
            return;
        }

        input.addEventListener('change', function () {

            const file = this.files && this.files[0];

            if (!file) {
                return;
            }

            if (!allowedTypes.includes(file.type)) {
                alert('Please select a JPG, PNG or WEBP image.');
                this.value = '';
                return;
            }

            if (file.size === 0 || file.size > 5 * 1024 * 1024) {
                alert('Image size must be greater than 0 and must not exceed 5MB.');
                this.value = '';
                return;
            }

            // New image takes priority over remove checkbox.
            if (removeInput) {
                removeInput.checked = false;
            }

            const imageUrl = URL.createObjectURL(file);

            previewIds.forEach(function (id) {

                const image = document.getElementById(id);

                if (image) {
                    image.src = imageUrl;
                    image.hidden = false;
                }

            });

            placeholderIds.forEach(function (id) {

                const placeholder = document.getElementById(id);

                if (placeholder) {
                    placeholder.hidden = true;
                }

            });

        });

    }

    // LOGO PREVIEW

    previewImage(
        logoInput,
        [
            'shopLogoPreview',
            'shopLogoUploadPreview'
        ],
        [
            'shopLogoPlaceholder',
            'shopLogoUploadPlaceholder'
        ],
        removeLogoInput
    );

    // COVER PREVIEW

    previewImage(
        coverInput,
        [
            'shopCoverPreview',
            'shopCoverUploadPreview'
        ],
        [
            'shopCoverPlaceholder',
            'shopCoverUploadPlaceholder'
        ],
        removeCoverInput
    );

});
</script>
