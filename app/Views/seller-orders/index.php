
<?php
$base = '/unihub-php';

$statusLabels = [
    'pending' => 'Menunggu Tindakan',
    'accepted' => 'Diterima',
    'rejected' => 'Ditolak',
    'cancelled' => 'Dibatalkan',
    'completed' => 'Selesai',
    'needs_review' => 'Perlu Semakan',
    'disputed' => 'Dalam Pertikaian',
    'expired' => 'Tamat Tempoh',
];

$statusClasses = [
    'pending' => 'warning',
    'accepted' => 'info',
    'rejected' => 'danger',
    'cancelled' => 'muted',
    'completed' => 'success',
    'needs_review' => 'warning',
    'disputed' => 'danger',
    'expired' => 'muted',
];
?>

<div class="orders-page">
    <div class="orders-heading">
        <div>
            <h1>Seller Orders</h1>
            <p>Urus permintaan pesanan COD daripada pembeli.</p>
        </div>
    </div>

    <?php if (empty($orders)): ?>
        <div class="orders-empty">
            <h3>Belum ada pesanan masuk</h3>
            <p>Permintaan COD daripada pembeli akan dipaparkan di sini.</p>
            <a href="<?= $base ?>/marketplace">Explore Marketplace</a>
        </div>
    <?php else: ?>

        <div class="orders-list">
            <?php foreach ($orders as $order): ?>
                <?php
                $status = $order['status'];
                $statusLabel = $statusLabels[$status] ?? ucfirst($status);
                $statusClass = $statusClasses[$status] ?? 'muted';
                ?>

                <article class="order-card">

                    <div class="order-card-header">
                        <div class="order-seller">
                            <?php if (!empty($order['buyer_avatar'])): ?>
                                <img
                                    src="<?= htmlspecialchars($order['buyer_avatar']) ?>"
                                    alt="Buyer avatar"
                                >
                            <?php else: ?>
                                <div class="seller-avatar-placeholder">
                                    <?= strtoupper(substr($order['buyer_name'], 0, 1)) ?>
                                </div>
                            <?php endif; ?>

                            <div>
                                <strong><?= htmlspecialchars($order['buyer_name']) ?></strong>

                                <?php if (!empty($order['buyer_username'])): ?>
                                    <span>
                                        @<?= htmlspecialchars($order['buyer_username']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <span class="order-status <?= $statusClass ?>">
                            <?= htmlspecialchars($statusLabel) ?>
                        </span>
                    </div>

                    <div class="order-items">
                        <?php foreach ($order['items'] as $item): ?>
                            <div class="order-item">
                                <?php if (!empty($item['image_path'])): ?>
                                    <?php
                                    $image = $item['image_path'];

                                    if (
                                        !preg_match('/^https?:\/\//i', $image)
                                        && strpos($image, '/') === 0
                                    ) {
                                        $image = $base . $image;
                                    } elseif (
                                        !preg_match('/^https?:\/\//i', $image)
                                    ) {
                                        $image = $base . '/' . $image;
                                    }
                                    ?>

                                    <img
                                        src="<?= htmlspecialchars($image) ?>"
                                        alt="<?= htmlspecialchars($item['product_title']) ?>"
                                    >
                                <?php else: ?>
                                    <div class="order-item-placeholder">No Image</div>
                                <?php endif; ?>

                                <div class="order-item-info">
                                    <strong>
                                        <?= htmlspecialchars($item['product_title']) ?>
                                    </strong>
                                    <span>
                                        <?= ucfirst($item['listing_type']) ?>
                                        · Qty <?= (int) $item['quantity'] ?>
                                    </span>
                                </div>

                                <strong class="order-item-price">
                                    RM <?= number_format((float) $item['line_total'], 2) ?>
                                </strong>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="order-details">
                        <div>
                            <span>Order Date</span>
                            <strong>
                                <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?>
                            </strong>
                        </div>

                        <div>
                            <span>Fulfilment</span>
                            <strong>
                                <?= $order['fulfillment_method'] === 'meetup'
                                    ? 'Meet-up'
                                    : 'Delivery' ?>
                            </strong>
                        </div>

                        <?php if ($order['fulfillment_method'] === 'meetup'): ?>
                            <div>
                                <span>Meet-up Location</span>
                                <strong>
                                    <?= htmlspecialchars($order['meetup_location'] ?? '-') ?>
                                </strong>
                            </div>

                            <div>
                                <span>Meet-up Date</span>
                                <strong>
                                    <?= !empty($order['meetup_datetime'])
                                        ? date('d M Y, h:i A', strtotime($order['meetup_datetime']))
                                        : '-' ?>
                                </strong>
                            </div>
                        <?php else: ?>
                            <div>
                                <span>Delivery Recipient</span>
                                <strong>
                                    <?= htmlspecialchars($order['delivery_recipient_name'] ?? '-') ?>
                                </strong>
                            </div>

                            <div>
                                <span>Delivery Phone</span>
                                <strong>
                                    <?= htmlspecialchars($order['delivery_phone'] ?? '-') ?>
                                </strong>
                            </div>

                            <div>
                                <span>Delivery Address</span>
                                <strong>
                                    <?= nl2br(htmlspecialchars($order['delivery_address'] ?? '-')) ?>
                                </strong>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($order['buyer_note'])): ?>
                        <div class="order-note">
                            <span>Buyer Note</span>
                            <p><?= nl2br(htmlspecialchars($order['buyer_note'])) ?></p>
                        </div>
                    <?php endif; ?>

                    <div class="order-card-footer">
                        <div>
                            <span>Total COD</span>
                            <strong>
                                RM <?= number_format((float) $order['total_amount'], 2) ?>
                            </strong>
                        </div>

                        <small>
                            Order #<?= htmlspecialchars(substr($order['id'], 0, 8)) ?>
                        </small>
                    </div>

                    <?php if ($status === 'pending'): ?>
                        <div class="seller-order-actions">

                            <form
                                method="POST"
                                action="<?= $base ?>/seller-orders/<?= htmlspecialchars($order['id']) ?>/respond"
                                onsubmit="return confirm('Adakah anda pasti mahu menolak pesanan ini?');"
                            >
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="reject">

                                <button type="submit" class="seller-order-reject">
                                    Reject Order
                                </button>
                            </form>

                            <form
                                method="POST"
                                action="<?= $base ?>/seller-orders/<?= htmlspecialchars($order['id']) ?>/respond"
                                onsubmit="return confirm('Adakah anda pasti mahu menerima pesanan ini?');"
                            >
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="accept">

                                <button type="submit" class="seller-order-accept">
                                    Accept Order
                                </button>
                            </form>

                        </div>
                    <?php endif; ?>

                    <?php if ($status === 'accepted'): ?>

                        <div class="cod-proof-section">
                            <h3>Complete Order Handover</h3>
                            <p>
                                Upload gambar sebagai bukti produk telah diserahkan
                                kepada buyer.
                            </p>

                            <form
                                method="POST"
                                enctype="multipart/form-data"
                                action="<?= $base ?>/seller-orders/<?= e($order['id']) ?>/handover"
                            >
                                <?= csrf_field() ?>

                                <label for="proof-<?= e($order['id']) ?>">
                                    Handover Proof Image
                                </label>

                                <input
                                    id="proof-<?= e($order['id']) ?>"
                                    type="file"
                                    name="proof_image"
                                    accept="image/jpeg,image/png,image/webp"
                                    required
                                >

                                <label>Description (optional)</label>

                                <input
                                    type="text"
                                    name="description"
                                    maxlength="500"
                                    placeholder="Contoh: Produk telah diserahkan kepada buyer."
                                >

                                <button type="submit" class="seller-order-accept">
                                    Submit Handover Proof
                                </button>
                            </form>
                        </div>

                    <?php endif; ?>

                    <?php if (!empty($order['proofs'])): ?>

                        <div class="cod-proof-history">
                            <h3>Order Proofs</h3>

                            <?php foreach ($order['proofs'] as $proof): ?>
                                <?php
                                $proofImage = $proof['image_path'];

                                if (!preg_match('/^https?:\/\//i', $proofImage)) {
                                    $proofImage = $base . '/' . ltrim($proofImage, '/');
                                }
                                ?>

                                <div>
                                    <strong>
                                        <?= $proof['proof_type'] === 'seller_handover'
                                            ? 'Seller Handover'
                                            : 'Buyer Receipt' ?>
                                    </strong>

                                    <a
                                        href="<?= e($proofImage) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        View Proof
                                    </a>

                                    <?php if (!empty($proof['description'])): ?>
                                        <p><?= e($proof['description']) ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                    <?php endif; ?>

                </article>
            <?php endforeach; ?>
        </div>

    <?php endif; ?>
</div>
