
<?php
$base = '/unihub-php';
$groups = $groups ?? [];
$cartCount = (int) ($cartCount ?? 0);
$cartLimit = (int) ($cartLimit ?? 20);

$formatImage = static function ($path) use ($base): ?string {
    if (!is_string($path) || trim($path) === '') {
        return null;
    }

    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }

    return rtrim($base, '/') . '/' . ltrim($path, '/');
};

$totalAvailable = 0;

foreach ($groups as $group) {
    foreach ($group['items'] as $item) {
        if (!empty($item['is_available'])) {
            $totalAvailable++;
        }
    }
}
?>

<section class="cart-page">
    <div class="cart-container">

        <div class="cart-heading">
            <div>
                <span class="cart-eyebrow">UNIHUB MARKETPLACE</span>
                <h1>My Cart</h1>
                <p>Review your selected products before proceeding.</p>
            </div>

            <div class="cart-count-badge">
                <i data-lucide="shopping-cart"></i>
                <span><?= $cartCount ?> / <?= $cartLimit ?> products</span>
            </div>
        </div>

        <?php if (empty($groups)): ?>

            <div class="cart-empty">
                <div class="cart-empty-icon">
                    <i data-lucide="shopping-basket"></i>
                </div>

                <h2>Your Cart is empty</h2>

                <p>
                    Looks like you haven't added anything to your Cart yet.
                    Discover something useful from your campus community.
                </p>

                <a href="<?= $base ?>/marketplace" class="cart-primary-btn">
                    Explore Marketplace
                    <i data-lucide="arrow-right"></i>
                </a>
            </div>

        <?php else: ?>

            <div class="cart-layout">

                <div class="cart-main">

                    <div class="cart-toolbar">
                        <label class="cart-checkbox-label">
                            <input
                                type="checkbox"
                                id="cart-select-all"
                            >
                            <span>Select all available products</span>
                        </label>

                        <span class="cart-available-count">
                            <?= $totalAvailable ?> available
                        </span>
                    </div>

                    <?php foreach ($groups as $group): ?>

                        <section class="cart-seller-group">

                            <div class="cart-seller-heading">
                                <div class="cart-seller-identity">
                                    <i data-lucide="store"></i>

                                    <strong>
                                        <?= e($group['seller_name']) ?>
                                    </strong>
                                </div>

                                <label class="cart-checkbox-label cart-seller-select">
                                    <input
                                        type="checkbox"
                                        class="seller-select-all"
                                    >
                                    <span>Select seller</span>
                                </label>
                            </div>

                            <div class="cart-items">

                                <?php foreach ($group['items'] as $item): ?>

                                    <?php
                                    $available = !empty($item['is_available']);
                                    $image = $formatImage($item['cover_image'] ?? null);
                                    ?>

                                    <article
                                        class="cart-product <?= !$available ? 'is-unavailable' : '' ?>"
                                        data-price="<?= e((string) $item['price']) ?>"
                                        data-available="<?= $available ? '1' : '0' ?>"
                                    >

                                        <label class="cart-product-check">
                                            <input
                                                type="checkbox"
                                                class="cart-item-checkbox"
                                                value="<?= e($item['id']) ?>"
                                                <?= !$available ? 'disabled' : '' ?>
                                            >
                                        </label>

                                        <a
                                            href="<?= $base ?>/listing/<?= e($item['id']) ?>"
                                            class="cart-product-image"
                                        >
                                            <?php if ($image): ?>
                                                <img
                                                    src="<?= e($image) ?>"
                                                    alt="<?= e($item['title']) ?>"
                                                >
                                            <?php else: ?>
                                                <div class="cart-image-placeholder">
                                                    <i data-lucide="image"></i>
                                                </div>
                                            <?php endif; ?>
                                        </a>

                                        <div class="cart-product-info">

                                            <div class="cart-product-top">
                                                <div>
                                                    <span class="cart-product-type">
                                                        <?= ($item['listing_type'] ?? '') === 'stock'
                                                            ? 'STOCK'
                                                            : 'USED ITEM' ?>
                                                    </span>

                                                    <h3>
                                                        <a href="<?= $base ?>/listing/<?= e($item['id']) ?>">
                                                            <?= e($item['title']) ?>
                                                        </a>
                                                    </h3>
                                                </div>

                                                <strong class="cart-product-price">
                                                    RM <?= number_format((float) $item['price'], 2) ?>
                                                </strong>
                                            </div>

                                            <div class="cart-product-meta">
                                                <?php if (!empty($item['location'])): ?>
                                                    <span>
                                                        <i data-lucide="map-pin"></i>
                                                        <?= e($item['location']) ?>
                                                    </span>
                                                <?php endif; ?>

                                                <?php if (($item['listing_type'] ?? '') === 'stock'): ?>
                                                    <span>
                                                        <i data-lucide="package"></i>
                                                        <?= (int) $item['available_stock'] ?> available
                                                    </span>
                                                <?php endif; ?>
                                            </div>

                                            <div class="cart-product-bottom">

                                                <?php if (!$available): ?>
                                                    <span class="cart-unavailable-label">
                                                        <i data-lucide="alert-circle"></i>
                                                        Product unavailable
                                                    </span>
                                                <?php else: ?>
                                                    <span class="cart-available-label">
                                                        <i data-lucide="check-circle"></i>
                                                        Available
                                                    </span>
                                                <?php endif; ?>

                                                <form
                                                    method="POST"
                                                    action="<?= $base ?>/cart/remove/<?= e($item['id']) ?>"
                                                    onsubmit="return confirm('Remove this product from your Cart?')"
                                                >
                                                    <?= csrf_field() ?>

                                                    <button
                                                        type="submit"
                                                        class="cart-remove-btn"
                                                    >
                                                        <i data-lucide="trash-2"></i>
                                                        Remove
                                                    </button>
                                                </form>

                                            </div>
                                        </div>
                                    </article>

                                <?php endforeach; ?>

                            </div>
                        </section>

                    <?php endforeach; ?>

                </div>

                <aside class="cart-summary">

                    <div class="cart-summary-card">
                        <h2>Order Summary</h2>

                        <div class="cart-summary-line">
                            <span>Selected products</span>
                            <strong id="cart-selected-count">0</strong>
                        </div>

                        <div class="cart-summary-line">
                            <span>Subtotal</span>
                            <strong id="cart-subtotal">RM 0.00</strong>
                        </div>

                        <div class="cart-summary-divider"></div>

                        <div class="cart-summary-total">
                            <span>Total</span>
                            <strong id="cart-total">RM 0.00</strong>
                        </div>

                        
                        <form
                            method="POST"
                            action="<?= $base ?>/checkout"
                            id="cart-checkout-form"
                        >
                            <?= csrf_field() ?>

                            <div id="checkout-selected-inputs"></div>

                            <button
                                type="submit"
                                class="cart-checkout-btn"
                                id="cart-checkout-btn"
                                disabled
                            >
                                Continue
                                <i data-lucide="arrow-right"></i>
                            </button>
                        </form>


                        <p class="cart-summary-note">
                            Select products to continue. COD availability
                            and delivery arrangements will be handled
                            in the next step.
                        </p>
                    </div>

                    <div class="cart-security-note">
                        <i data-lucide="shield-check"></i>
                        <span>Shop with your verified campus community.</span>
                    </div>

                </aside>

            </div>

        <?php endif; ?>

    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectAll = document.getElementById('cart-select-all');
    const itemCheckboxes = Array.from(
        document.querySelectorAll('.cart-item-checkbox:not(:disabled)')
    );
    const sellerGroups = Array.from(
        document.querySelectorAll('.cart-seller-group')
    );

    const countElement = document.getElementById('cart-selected-count');
    const subtotalElement = document.getElementById('cart-subtotal');
    const totalElement = document.getElementById('cart-total');
    const checkoutButton = document.getElementById('cart-checkout-btn');

    if (!selectAll || !countElement) {
        return;
    }

    const money = (amount) => {
        return 'RM ' + amount.toLocaleString('en-MY', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    };

    function updateCart() {
        let selectedCount = 0;
        let subtotal = 0;

        itemCheckboxes.forEach((checkbox) => {
            if (!checkbox.checked) return;

            const product = checkbox.closest('.cart-product');
            const price = Number(product.dataset.price || 0);

            selectedCount++;
            subtotal += price;
        });

        countElement.textContent = selectedCount;
        subtotalElement.textContent = money(subtotal);
        totalElement.textContent = money(subtotal);

        checkoutButton.disabled = selectedCount === 0;

        const selectedAll = itemCheckboxes.length > 0 &&
            itemCheckboxes.every((checkbox) => checkbox.checked);

        const selectedSome = itemCheckboxes.some(
            (checkbox) => checkbox.checked
        );

        selectAll.checked = selectedAll;
        selectAll.indeterminate = selectedSome && !selectedAll;

        sellerGroups.forEach((group) => {
            const sellerSelect = group.querySelector('.seller-select-all');

            const sellerItems = Array.from(
                group.querySelectorAll('.cart-item-checkbox:not(:disabled)')
            );

            if (!sellerSelect) return;

            const allSelected = sellerItems.length > 0 &&
                sellerItems.every((checkbox) => checkbox.checked);

            const someSelected = sellerItems.some(
                (checkbox) => checkbox.checked
            );

            sellerSelect.checked = allSelected;
            sellerSelect.indeterminate = someSelected && !allSelected;
        });
    }

    selectAll.addEventListener('change', function () {
        itemCheckboxes.forEach((checkbox) => {
            checkbox.checked = selectAll.checked;
        });

        updateCart();
    });

    itemCheckboxes.forEach((checkbox) => {
        checkbox.addEventListener('change', updateCart);
    });

    sellerGroups.forEach((group) => {
        const sellerSelect = group.querySelector('.seller-select-all');

        if (!sellerSelect) return;

        sellerSelect.addEventListener('change', function () {
            group.querySelectorAll(
                '.cart-item-checkbox:not(:disabled)'
            ).forEach((checkbox) => {
                checkbox.checked = sellerSelect.checked;
            });

            updateCart();
        });
    });

    const checkoutForm = document.getElementById('cart-checkout-form');
    const selectedInputs = document.getElementById('checkout-selected-inputs');

    checkoutForm.addEventListener('submit', function (event) {
        const selectedIds = itemCheckboxes
            .filter((checkbox) => checkbox.checked)
            .map((checkbox) => checkbox.value);

        if (selectedIds.length === 0) {
            event.preventDefault();
            return;
        }

        selectedInputs.innerHTML = '';

        selectedIds.forEach((id) => {
            const input = document.createElement('input');

            input.type = 'hidden';
            input.name = 'listing_ids[]';
            input.value = id;

            selectedInputs.appendChild(input);
        });
    });

    updateCart();
});
</script>
