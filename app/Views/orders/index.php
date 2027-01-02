
<?php
$base = '/unihub-php';

$statusLabels = [
    'pending' => 'Menunggu Seller',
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
            <h1>My Orders</h1>
            <p>Semak dan pantau pesanan COD anda.</p>
        </div>
    </div>

    <?php if (empty($orders)): ?>
        <div class="orders-empty">
            <h3>Belum ada pesanan</h3>
            <p>Pesanan yang anda buat melalui checkout akan dipaparkan di sini.</p>
            <a href="<?= $base ?>/marketplace">Explore Marketplace</a>
        </div>
    <?php else: ?>

        <div class="orders-list">
            <?php foreach ($orders as $order): ?>
                <?php
                $status = $order['status'];
                $statusLabel = $statusLabels[$status] ?? ucfirst($status);
                $statusClass = $statusClasses[$status] ?? 'muted';

                $orderId = $order['id'];
                $proofs = $order['proofs'] ?? [];
                ?>

                <article class="order-card">
                    <div class="order-card-header">
                        <div class="order-seller">
                            <?php if (!empty($order['seller_avatar'])): ?>
                                <img
                                    src="<?= htmlspecialchars($order['seller_avatar']) ?>"
                                    alt="Seller avatar"
                                >
                            <?php else: ?>
                                <div class="seller-avatar-placeholder">
                                    <?= strtoupper(substr($order['seller_name'] ?? 'S', 0, 1)) ?>
                                </div>
                            <?php endif; ?>

                            <div>
                                <strong><?= htmlspecialchars($order['seller_name'] ?? 'Seller') ?></strong>

                                <?php if (!empty($order['seller_username'])): ?>
                                    <span>
                                        @<?= htmlspecialchars($order['seller_username']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <span class="order-status <?= htmlspecialchars($statusClass) ?>">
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
                            Order #<?= htmlspecialchars(substr($orderId, 0, 8)) ?>
                        </small>
                    </div>

                    <!-- ORDER TRACKING TIMELINE -->
                    <?php
                    $history = $order['history'] ?? [];

                    $trackingLabels = [
                        'pending' => 'Order Placed',
                        'accepted' => 'Seller Accepted Order',
                        'rejected' => 'Seller Rejected Order',
                        'cancelled' => 'Order Cancelled',
                        'needs_review' => 'Handover Proof Submitted',
                        'completed' => 'Order Completed',
                        'disputed' => 'Order Under Dispute',
                        'expired' => 'Order Expired',
                    ];
                    ?>

                    <section class="order-tracking">
                        <div class="order-tracking-heading">
                            <div>
                                <span class="order-tracking-eyebrow">
                                    ORDER ACTIVITY
                                </span>
                                <h3>Order Tracking</h3>
                            </div>

                            <span class="order-tracking-count">
                                <?= count($history) ?> updates
                            </span>
                        </div>

                        <?php if (empty($history)): ?>
                            <p class="order-tracking-empty">
                                No tracking activity available yet.
                            </p>
                        <?php else: ?>

                            <div class="order-tracking-timeline">
                                <?php foreach ($history as $index => $event): ?>
                                    <?php
                                    $eventStatus = $event['new_status'] ?? '';
                                    $eventLabel = $trackingLabels[$eventStatus]
                                        ?? ucfirst(str_replace('_', ' ', $eventStatus));

                                    $isLatest = $index === count($history) - 1;

                                    $eventNote = trim((string) ($event['note'] ?? ''));
                                    ?>

                                    <div class="order-tracking-event <?= $isLatest ? 'latest' : '' ?>">
                                        <div class="order-tracking-marker">
                                            <span></span>
                                        </div>

                                        <div class="order-tracking-content">
                                            <div class="order-tracking-event-header">
                                                <strong>
                                                    <?= htmlspecialchars($eventLabel) ?>
                                                </strong>

                                                <?php if ($isLatest): ?>
                                                    <span class="tracking-current-badge">
                                                        Latest
                                                    </span>
                                                <?php endif; ?>
                                            </div>

                                            <?php if ($eventNote !== ''): ?>
                                                <p>
                                                    <?= htmlspecialchars($eventNote) ?>
                                                </p>
                                            <?php endif; ?>

                                            <time>
                                                <?= date(
                                                    'd M Y, h:i A',
                                                    strtotime($event['created_at'])
                                                ) ?>
                                            </time>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                        <?php endif; ?>
                    </section>

                    <!-- Buyer cancellation -->
                    <?php if ($status === 'pending'): ?>
                        <div class="buyer-order-actions">
                            <form
                                method="POST"
                                action="<?= $base ?>/orders/<?= htmlspecialchars($orderId) ?>/cancel"
                                onsubmit="return confirm('Adakah anda pasti mahu membatalkan pesanan ini?');"
                            >
                                <?= csrf_field() ?>

                                <button
                                    type="submit"
                                    class="seller-order-reject"
                                >
                                    <i data-lucide="x-circle"></i>
                                    Cancel Order
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <!-- Seller handover proof -->
                    <?php if (!empty($proofs)): ?>
                        <?php
                        $handoverProofs = array_filter(
                            $proofs,
                            fn($proof) => $proof['proof_type'] === 'seller_handover'
                        );
                        ?>

                        <?php if (!empty($handoverProofs)): ?>
                            <div class="cod-proof-history">
                                <h3>Seller Handover Proof</h3>

                                <p>
                                    Seller telah menghantar bukti serahan pesanan.
                                    Sila semak gambar di bawah.
                                </p>

                                <div class="cod-proof-images">
                                    <?php foreach ($handoverProofs as $proof): ?>
                                        <?php
                                        $proofImage = $proof['image_path'];

                                        if (!preg_match('/^https?:\/\//i', $proofImage)) {
                                            $proofImage = $base . '/' . ltrim($proofImage, '/');
                                        }
                                        ?>

                                        <a
                                            href="<?= htmlspecialchars($proofImage) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            <img
                                                src="<?= htmlspecialchars($proofImage) ?>"
                                                alt="Seller handover proof"
                                            >
                                        </a>

                                        <?php if (!empty($proof['description'])): ?>
                                            <p>
                                                <?= htmlspecialchars($proof['description']) ?>
                                            </p>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <!-- Buyer receipt confirmation -->
                    <?php if ($status === 'needs_review'): ?>
                        <div class="buyer-order-confirm">
                            <div class="buyer-order-confirm-heading">
                                <i data-lucide="package-check"></i>

                                <div>
                                    <h3>Confirm Your Order</h3>
                                    <p>
                                        Seller telah menghantar bukti serahan.
                                        Sila pastikan anda telah menerima pesanan
                                        sebelum mengesahkannya.
                                    </p>
                                </div>
                            </div>

                            <form
                                method="POST"
                                action="<?= $base ?>/orders/<?= htmlspecialchars($orderId) ?>/confirm-receipt"
                                onsubmit="return confirm('Adakah anda telah menerima pesanan ini?');"
                            >
                                <?= csrf_field() ?>

                                <button
                                    type="submit"
                                    class="seller-order-accept"
                                >
                                    <i data-lucide="check-circle"></i>
                                    Confirm Received
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <!-- Completed order review -->
                    <?php if ($status === 'completed'): ?>
                        <div class="order-review-action">
                            <?php if (!empty($order['review_id'])): ?>
                                <span class="order-reviewed-label">
                                    <i data-lucide="check-circle"></i>
                                    Reviewed
                                </span>
                            <?php else: ?>
                                <a
                                    href="<?= $base ?>/orders/<?= htmlspecialchars($orderId) ?>/review"
                                    class="order-review-button"
                                >
                                    <i data-lucide="star"></i>
                                    Write a Review
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                </article>
            <?php endforeach; ?>
        </div>

    <?php endif; ?>
</div>
