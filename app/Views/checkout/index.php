
<?php
$base = '/unihub-php';
$groups = $groups ?? [];

$formatImage = static function ($path) use ($base): ?string {
    if (!is_string($path) || trim($path) === '') {
        return null;
    }

    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }

    return rtrim($base, '/') . '/' . ltrim($path, '/');
};

$grandTotal = 0;

foreach ($groups as $group) {
    $grandTotal += (float) ($group['subtotal'] ?? 0);
}
?>

<style>
.checkout-page {
    max-width: 1180px;
    margin: 0 auto;
    padding: 42px 24px 80px;
    color: #1e2125;
}

.checkout-heading {
    margin-bottom: 30px;
}

.checkout-eyebrow {
    color: #006be6;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 1.2px;
}

.checkout-heading h1 {
    margin: 8px 0;
    font-size: 32px;
    font-weight: 800;
}

.checkout-heading p {
    color: #68717d;
    margin: 0;
}

.checkout-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 340px;
    gap: 24px;
    align-items: start;
}

.checkout-main {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.checkout-card,
.checkout-summary-card {
    background: #fff;
    border: 1px solid #e5e9f0;
    border-radius: 14px;
    padding: 24px;
}

.checkout-card h2,
.checkout-summary-card h2 {
    margin: 0 0 18px;
    font-size: 19px;
    font-weight: 800;
}

.checkout-seller-heading {
    display: flex;
    align-items: center;
    gap: 10px;
    padding-bottom: 16px;
    border-bottom: 1px solid #e5e9f0;
    margin-bottom: 16px;
}

.checkout-seller-heading i {
    color: #006be6;
}

.checkout-seller-heading strong {
    font-size: 16px;
}

.checkout-product {
    display: flex;
    gap: 14px;
    align-items: center;
    padding: 12px 0;
}

.checkout-product + .checkout-product {
    border-top: 1px solid #f0f2f5;
}

.checkout-product-image {
    width: 68px;
    height: 68px;
    flex-shrink: 0;
    border-radius: 9px;
    overflow: hidden;
    background: #f2f4f7;
    display: flex;
    align-items: center;
    justify-content: center;
}

.checkout-product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.checkout-product-info {
    flex: 1;
    min-width: 0;
}

.checkout-product-info h3 {
    font-size: 14px;
    margin: 0 0 5px;
    font-weight: 700;
}

.checkout-product-info span {
    font-size: 12px;
    color: #68717d;
}

.checkout-product-price {
    font-size: 14px;
    font-weight: 800;
    white-space: nowrap;
}

.checkout-methods {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    margin: 20px 0;
}

.checkout-method-option {
    position: relative;
}

.checkout-method-option input {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}

.checkout-method-option label {
    min-height: 75px;
    border: 1px solid #e5e9f0;
    border-radius: 10px;
    padding: 14px;
    display: flex;
    align-items: center;
    gap: 12px;
    cursor: pointer;
    transition: .2s ease;
}

.checkout-method-option input:checked + label {
    border-color: #006be6;
    background: #f1f7ff;
}

.checkout-method-option label i {
    font-size: 21px;
    color: #006be6;
}

.checkout-method-option label strong {
    display: block;
    font-size: 14px;
}

.checkout-method-option label small {
    display: block;
    margin-top: 3px;
    color: #68717d;
    font-size: 11px;
}

.checkout-fields {
    display: none;
    flex-direction: column;
    gap: 14px;
    padding-top: 8px;
}

.checkout-fields.is-active {
    display: flex;
}

.checkout-field {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.checkout-field label {
    font-size: 13px;
    font-weight: 700;
}

.checkout-field input,
.checkout-field textarea {
    width: 100%;
    min-height: 44px;
    padding: 11px 13px;
    border: 1px solid #dce2ea;
    border-radius: 8px;
    font: inherit;
    font-size: 13px;
    background: #fff;
    outline: none;
}

.checkout-field textarea {
    min-height: 85px;
    resize: vertical;
}

.checkout-field input:focus,
.checkout-field textarea:focus {
    border-color: #006be6;
}

.checkout-field input::placeholder,
.checkout-field textarea::placeholder {
    color: #a0a8b3;
}

.checkout-summary {
    position: sticky;
    top: 24px;
}

.checkout-summary-line {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    margin: 14px 0;
    font-size: 13px;
    color: #68717d;
}

.checkout-summary-line strong {
    color: #1e2125;
}

.checkout-summary-divider {
    height: 1px;
    background: #e5e9f0;
    margin: 18px 0;
}

.checkout-summary-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-weight: 800;
}

.checkout-summary-total strong {
    font-size: 22px;
    color: #006be6;
}

.checkout-cod-note {
    background: #fffbea;
    border: 1px solid #f3e7a6;
    color: #665b20;
    padding: 12px;
    border-radius: 9px;
    font-size: 12px;
    line-height: 1.6;
    margin-top: 18px;
}

.checkout-submit-btn {
    width: 100%;
    min-height: 48px;
    border: 0;
    border-radius: 9px;
    background: #006be6;
    color: #fff;
    font-size: 14px;
    font-weight: 800;
    cursor: pointer;
    margin-top: 20px;
}

.checkout-submit-btn:hover {
    background: #0058c2;
}

.checkout-back-link {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    margin-top: 20px;
    color: #68717d;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
}

.checkout-back-link:hover {
    color: #006be6;
}

.checkout-required {
    color: #d93025;
}

@media (max-width: 850px) {
    .checkout-layout {
        grid-template-columns: 1fr;
    }

    .checkout-summary {
        position: static;
    }
}

@media (max-width: 520px) {
    .checkout-page {
        padding: 28px 15px 55px;
    }

    .checkout-card,
    .checkout-summary-card {
        padding: 18px;
    }

    .checkout-methods {
        grid-template-columns: 1fr;
    }

    .checkout-product-price {
        font-size: 12px;
    }
}
</style>

<section class="checkout-page">

    <div class="checkout-heading">
        <span class="checkout-eyebrow">UNIHUB MARKETPLACE</span>
        <h1>Checkout</h1>
        <p>Choose how you want to receive your products.</p>
    </div>

    <form
        method="POST"
        action="<?= $base ?>/checkout/submit"
        id="checkout-form"
    >
        <?= csrf_field() ?>

        <div class="checkout-layout">

            <div class="checkout-main">

                <?php foreach ($groups as $index => $group): ?>

                    <?php
                    $sellerId = $group['seller_id'];
                    ?>

                    <section class="checkout-card">

                        <div class="checkout-seller-heading">
                            <i data-lucide="store"></i>
                            <strong>
                                <?= e($group['seller_name']) ?>
                            </strong>
                        </div>

                        <div class="checkout-products">

                            <?php foreach ($group['items'] as $item): ?>

                                <?php
                                $image = $formatImage(
                                    $item['cover_image'] ?? null
                                );
                                ?>

                                <div class="checkout-product">

                                    <div class="checkout-product-image">
                                        <?php if ($image): ?>
                                            <img
                                                src="<?= e($image) ?>"
                                                alt="<?= e($item['title']) ?>"
                                            >
                                        <?php else: ?>
                                            <i data-lucide="image"></i>
                                        <?php endif; ?>
                                    </div>

                                    <div class="checkout-product-info">
                                        <h3><?= e($item['title']) ?></h3>

                                        <span>
                                            <?= ($item['listing_type'] ?? '') === 'stock'
                                                ? 'Stock product'
                                                : 'Used item' ?>
                                            · Quantity: 1
                                        </span>
                                    </div>

                                    <strong class="checkout-product-price">
                                        RM <?= number_format((float) $item['price'], 2) ?>
                                    </strong>

                                    <input
                                        type="hidden"
                                        name="listing_ids[]"
                                        value="<?= e($item['id']) ?>"
                                    >

                                </div>

                            <?php endforeach; ?>

                        </div>

                        <div class="checkout-summary-divider"></div>

                        <div class="checkout-summary-line">
                            <span>Seller subtotal</span>
                            <strong>
                                RM <?= number_format((float) $group['subtotal'], 2) ?>
                            </strong>
                        </div>

                        <h2>Delivery Method</h2>

                        <div class="checkout-methods">

                            <div class="checkout-method-option">
                                <input
                                    type="radio"
                                    id="meetup-<?= $index ?>"
                                    name="orders[<?= $index ?>][method]"
                                    value="meetup"
                                    required
                                >

                                <label for="meetup-<?= $index ?>">
                                    <i data-lucide="map-pin"></i>
                                    <span>
                                        <strong>Meet-up</strong>
                                        <small>Meet the seller in person</small>
                                    </span>
                                </label>
                            </div>

                            <div class="checkout-method-option">
                                <input
                                    type="radio"
                                    id="delivery-<?= $index ?>"
                                    name="orders[<?= $index ?>][method]"
                                    value="delivery"
                                >

                                <label for="delivery-<?= $index ?>">
                                    <i data-lucide="truck"></i>
                                    <span>
                                        <strong>Delivery</strong>
                                        <small>Seller delivers to your address</small>
                                    </span>
                                </label>
                            </div>

                        </div>

                        <div
                            class="checkout-fields meetup-fields"
                            data-group="<?= $index ?>"
                        >

                            <div class="checkout-field">
                                <label>
                                    Proposed meet-up location
                                    <span class="checkout-required">*</span>
                                </label>

                                <input
                                    type="text"
                                    name="orders[<?= $index ?>][meetup_location]"
                                    placeholder="e.g. UiTM Machang Library"
                                    maxlength="255"
                                >
                            </div>

                            <div class="checkout-field">
                                <label>
                                    Proposed date and time
                                    <span class="checkout-required">*</span>
                                </label>

                                <input
                                    type="datetime-local"
                                    name="orders[<?= $index ?>][meetup_datetime]"
                                    min="<?= date('Y-m-d\TH:i') ?>"
                                >
                            </div>

                        </div>

                        <div
                            class="checkout-fields delivery-fields"
                            data-group="<?= $index ?>"
                        >

                        <div class="checkout-address-field">
                            <label for="delivery-address-<?= $index ?>">
                                Pilih alamat penghantaran
                            </label>

                            <?php if (!empty($addresses)): ?>
                                <select
                                    id="delivery-address-<?= $index ?>"
                                    name="orders[<?= $index ?>][address_id]"
                                    class="delivery-address-select"
                                    required
                                >
                                    <option value="">Pilih alamat</option>

                                    <?php foreach ($addresses as $savedAddress): ?>
                                        <option
                                            value="<?= (int) $savedAddress['id'] ?>"
                                            <?= (int) $savedAddress['id'] === (int) $defaultAddressId ? 'selected' : '' ?>
                                        >
                                            <?= htmlspecialchars($savedAddress['label']) ?>
                                            —
                                            <?= htmlspecialchars($savedAddress['recipient_name']) ?>
                                            (<?= htmlspecialchars($savedAddress['phone']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <div class="delivery-address-preview" id="delivery-preview-<?= $index ?>">
                                    <?php foreach ($addresses as $savedAddress): ?>
                                        <div
                                            class="delivery-address-details"
                                            data-address-id="<?= (int) $savedAddress['id'] ?>"
                                            <?= (int) $savedAddress['id'] === (int) $defaultAddressId ? '' : 'hidden' ?>
                                        >
                                            <strong>
                                                <?= htmlspecialchars($savedAddress['recipient_name']) ?>
                                            </strong>
                                            <p><?= htmlspecialchars($savedAddress['phone']) ?></p>
                                            <p>
                                                <?= htmlspecialchars($savedAddress['address_line']) ?>,
                                                <?= htmlspecialchars($savedAddress['postcode']) ?>
                                                <?= htmlspecialchars($savedAddress['city']) ?>,
                                                <?= htmlspecialchars($savedAddress['state']) ?>
                                            </p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p>Anda belum menyimpan sebarang alamat penghantaran.</p>
                            <?php endif; ?>

                            <a href="<?= $base ?>/addresses" target="_blank">
                                + Urus alamat saya
                            </a>
                        </div>

                        </div>

                        <div class="checkout-field" style="margin-top:18px">
                            <label>Note to seller (optional)</label>

                            <textarea
                                name="orders[<?= $index ?>][buyer_note]"
                                placeholder="Additional information for the seller..."
                            ></textarea>
                        </div>

                    </section>

                <?php endforeach; ?>

            </div>

            <aside class="checkout-summary">

                <div class="checkout-summary-card">

                    <h2>Order Summary</h2>

                    <div class="checkout-summary-line">
                        <span>Seller groups</span>
                        <strong><?= count($groups) ?></strong>
                    </div>

                    <div class="checkout-summary-line">
                        <span>Products</span>
                        <strong><?= count($items) ?></strong>
                    </div>

                    <div class="checkout-summary-line">
                        <span>Payment method</span>
                        <strong>Cash on Delivery</strong>
                    </div>

                    <div class="checkout-summary-divider"></div>

                    <div class="checkout-summary-total">
                        <span>Subtotal</span>
                        <strong>
                            RM <?= number_format($grandTotal, 2) ?>
                        </strong>
                    </div>

                    <div class="checkout-cod-note">
                        <strong>Cash on Delivery</strong>
                        <br>
                        Payment is made in cash when the product is handed
                        over. Your COD request will first be sent to the seller
                        for approval.
                    </div>

                    <button
                        type="submit"
                        class="checkout-submit-btn"
                        <?= empty($groups) ? 'disabled' : '' ?>
                    >
                        Place COD Request
                        <i data-lucide="arrow-right"></i>
                    </button>

                    <a href="<?= $base ?>/cart" class="checkout-back-link">
                        <i data-lucide="arrow-left"></i>
                        Back to Cart
                    </a>

                </div>

            </aside>

        </div>

    </form>

</section>

<script>

document.addEventListener('DOMContentLoaded', function () {

    document.querySelectorAll('.checkout-card').forEach((card) => {

        const methodInputs = card.querySelectorAll(
            'input[type="radio"][name*="[method]"]'
        );

        const meetupFields = card.querySelector('.meetup-fields');
        const deliveryFields = card.querySelector('.delivery-fields');

        function updateMethod() {
            const selected = card.querySelector(
                'input[type="radio"][name*="[method]"]:checked'
            );

            const method = selected ? selected.value : '';

            meetupFields.classList.toggle(
                'is-active',
                method === 'meetup'
            );

            deliveryFields.classList.toggle(
                'is-active',
                method === 'delivery'
            );

            meetupFields.querySelectorAll('input, textarea, select').forEach((input) => {
                input.required = method === 'meetup';
                input.disabled = method !== 'meetup';
            });

            deliveryFields.querySelectorAll('input, textarea, select').forEach((input) => {
                input.required = method === 'delivery';
                input.disabled = method !== 'delivery';
            });
        }

        methodInputs.forEach((input) => {
            input.addEventListener('change', updateMethod);
        });

        updateMethod();
    });

    document.querySelectorAll('.delivery-address-select').forEach((select) => {

        const preview = document.getElementById(
            select.id.replace('delivery-address-', 'delivery-preview-')
        );

        function updateAddressPreview() {
            if (!preview) return;

            preview.querySelectorAll('.delivery-address-details').forEach((item) => {
                item.hidden = item.dataset.addressId !== select.value;
            });
        }

        select.addEventListener('change', updateAddressPreview);
        updateAddressPreview();
    });

});


document.querySelectorAll('.delivery-address-select').forEach((select) => {
    const preview = document.getElementById(
        select.id.replace('delivery-address-', 'delivery-preview-')
    );

    function updateAddressPreview() {
        if (!preview) return;

        preview.querySelectorAll('.delivery-address-details').forEach((item) => {
            item.hidden = item.dataset.addressId !== select.value;
        });
    }

    select.addEventListener('change', updateAddressPreview);
    updateAddressPreview();
});

</script>
