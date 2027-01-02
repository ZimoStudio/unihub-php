
<?php

class BuyerOrderController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function index(): void
    {
        if (empty($_SESSION['auth']['user']['id'])) {
            header('Location: /unihub-php/login');
            exit;
        }

        $buyerId = $_SESSION['auth']['user']['id'];

        $stmt = $this->db->prepare("
            SELECT
                o.*,
                COALESCE(p.full_name, u.email) AS seller_name,
                p.username AS seller_username,
                p.avatar_url AS seller_avatar,
                p.is_student_verified AS seller_verified,
                sr.id AS review_id,
                sr.rating AS review_rating,
                sr.comment AS review_comment
            FROM cod_orders o
            INNER JOIN users u
                ON u.id = o.seller_id
            LEFT JOIN profiles p
                ON p.user_id = u.id
            LEFT JOIN seller_reviews sr
                ON sr.transaction_id = o.id
            WHERE o.buyer_id = ?
            ORDER BY o.created_at DESC
        ");

        $stmt->execute([$buyerId]);

        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($orders)) {
            $orderIds = array_column($orders, 'id');

            $placeholders = implode(
                ',',
                array_fill(0, count($orderIds), '?')
            );

            // ORDER ITEMS AND PRODUCT IMAGES
            $itemStmt = $this->db->prepare("
                SELECT
                    oi.*,
                    li.image_path
                FROM cod_order_items oi
                LEFT JOIN (
                    SELECT
                        listing_id,
                        MIN(sort_order) AS first_order
                    FROM listing_images
                    GROUP BY listing_id
                ) first_image
                    ON first_image.listing_id = oi.listing_id
                LEFT JOIN listing_images li
                    ON li.listing_id = first_image.listing_id
                    AND li.sort_order = first_image.first_order
                WHERE oi.order_id IN ($placeholders)
                ORDER BY oi.id ASC
            ");

            $itemStmt->execute($orderIds);

            $itemsByOrder = [];

            foreach ($itemStmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
                $itemsByOrder[$item['order_id']][] = $item;
            }

            // ORDER PROOFS
            $proofStmt = $this->db->prepare("
                SELECT
                    id,
                    order_id,
                    uploaded_by,
                    proof_type,
                    image_path,
                    description,
                    created_at
                FROM cod_order_proofs
                WHERE order_id IN ($placeholders)
                ORDER BY created_at ASC
            ");

            $proofStmt->execute($orderIds);

            $proofsByOrder = [];

            foreach ($proofStmt->fetchAll(PDO::FETCH_ASSOC) as $proof) {
                $proofsByOrder[$proof['order_id']][] = $proof;
            }

            // ORDER STATUS HISTORY
            $historyStmt = $this->db->prepare("
                SELECT
                    id,
                    order_id,
                    actor_id,
                    old_status,
                    new_status,
                    note,
                    created_at
                FROM cod_order_status_logs
                WHERE order_id IN ($placeholders)
                ORDER BY created_at ASC, id ASC
            ");

            $historyStmt->execute($orderIds);

            $historyByOrder = [];

            foreach ($historyStmt->fetchAll(PDO::FETCH_ASSOC) as $history) {
                $historyByOrder[$history['order_id']][] = $history;
            }

            // ATTACH RELATED DATA
            foreach ($orders as &$order) {
                $orderId = $order['id'];

                $order['items'] =
                    $itemsByOrder[$orderId] ?? [];

                $order['proofs'] =
                    $proofsByOrder[$orderId] ?? [];

                $order['history'] =
                    $historyByOrder[$orderId] ?? [];
            }

            unset($order);
        }

        view('orders/index', [
            'orders' => $orders,
        ]);
    }

    public function cancel(string $orderId): void
    {
        verify_csrf();

        if (empty($_SESSION['auth']['user']['id'])) {
            header('Location: /unihub-php/login');
            exit;
        }

        $buyerId = $_SESSION['auth']['user']['id'];

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                SELECT id, status
                FROM cod_orders
                WHERE id = ?
                AND buyer_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$orderId, $buyerId]);

            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order || $order['status'] !== 'pending') {
                throw new RuntimeException(
                    'Pesanan ini tidak boleh dibatalkan.'
                );
            }

            $itemsStmt = $this->db->prepare("
                SELECT listing_id, quantity
                FROM cod_order_items
                WHERE order_id = ?
                AND listing_id IS NOT NULL
                FOR UPDATE
            ");

            $itemsStmt->execute([$orderId]);

            $release = $this->db->prepare("
                UPDATE listings
                SET reserved_quantity = reserved_quantity - ?
                WHERE id = ?
                AND reserved_quantity >= ?
            ");

            foreach ($itemsStmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
                $qty = (int) $item['quantity'];

                $release->execute([
                    $qty,
                    $item['listing_id'],
                    $qty
                ]);

                if ($release->rowCount() !== 1) {
                    throw new RuntimeException(
                        'Gagal melepaskan stok produk.'
                    );
                }
            }

            $update = $this->db->prepare("
                UPDATE cod_orders
                SET
                    status = 'cancelled',
                    cancelled_at = NOW()
                WHERE id = ?
                AND buyer_id = ?
                AND status = 'pending'
            ");

            $update->execute([$orderId, $buyerId]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException(
                    'Pesanan gagal dibatalkan.'
                );
            }

            $log = $this->db->prepare("
                INSERT INTO cod_order_status_logs
                    (order_id, actor_id, old_status, new_status, note)
                VALUES (?, ?, 'pending', 'cancelled', ?)
            ");

            $log->execute([
                $orderId,
                $buyerId,
                'Buyer cancelled the COD order. Reserved stock released.'
            ]);

            $this->db->commit();

            $_SESSION['flash_success'] =
                'Pesanan berjaya dibatalkan.';

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log(
                'Buyer COD cancellation: ' . $e->getMessage()
            );

            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: /unihub-php/orders');
        exit;
    }

    public function confirmReceipt(string $orderId): void
    {
        verify_csrf();

        if (empty($_SESSION['auth']['user']['id'])) {
            header('Location: /unihub-php/login');
            exit;
        }

        $buyerId = $_SESSION['auth']['user']['id'];

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                SELECT id, seller_id, status
                FROM cod_orders
                WHERE id = ?
                AND buyer_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$orderId, $buyerId]);

            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order || $order['status'] !== 'needs_review') {
                throw new RuntimeException(
                    'Pesanan belum sedia untuk disahkan.'
                );
            }

            // ENSURE SELLER HANDOVER PROOF EXISTS
            $proofStmt = $this->db->prepare("
                SELECT id
                FROM cod_order_proofs
                WHERE order_id = ?
                AND proof_type = 'seller_handover'
                LIMIT 1
            ");

            $proofStmt->execute([$orderId]);

            if (!$proofStmt->fetch()) {
                throw new RuntimeException(
                    'Bukti serahan seller tidak dijumpai.'
                );
            }

            // COMPLETE ORDER
            $update = $this->db->prepare("
                UPDATE cod_orders
                SET
                    status = 'completed',
                    completed_at = NOW()
                WHERE id = ?
                AND buyer_id = ?
                AND status = 'needs_review'
            ");

            $update->execute([$orderId, $buyerId]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException(
                    'Pesanan gagal disahkan.'
                );
            }

            // RECORD STATUS CHANGE
            $log = $this->db->prepare("
                INSERT INTO cod_order_status_logs
                    (order_id, actor_id, old_status, new_status, note)
                VALUES (?, ?, 'needs_review', 'completed', ?)
            ");

            $log->execute([
                $orderId,
                $buyerId,
                'Buyer confirmed receipt of the COD order.'
            ]);

            // NOTIFY SELLER
            $notificationService = new NotificationService($this->db);

            $notificationService->create(
                $order['seller_id'],
                'cod_order_completed',
                'COD order completed',
                'The buyer has confirmed receipt of the order. Your transaction is now completed.',
                $buyerId,
                '/unihub-php/seller-orders',
                $orderId
            );

            $this->db->commit();

            $_SESSION['flash_success'] =
                'Penerimaan pesanan berjaya disahkan.';

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log(
                'Buyer COD confirmation: ' . $e->getMessage()
            );

            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: /unihub-php/orders');
        exit;
    }
}
