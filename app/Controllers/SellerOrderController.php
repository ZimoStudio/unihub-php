
<?php

class SellerOrderController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    private function requireLogin(): string
    {
        if (empty($_SESSION['auth']['user']['id'])) {
            header('Location: /unihub-php/login');
            exit;
        }

        return $_SESSION['auth']['user']['id'];
    }

    public function index(): void
    {
        $sellerId = $this->requireLogin();

        $stmt = $this->db->prepare("
            SELECT
                o.*,
                COALESCE(p.full_name, u.email) AS buyer_name,
                p.username AS buyer_username,
                p.avatar_url AS buyer_avatar
            FROM cod_orders o
            INNER JOIN users u ON u.id = o.buyer_id
            LEFT JOIN profiles p ON p.user_id = u.id
            WHERE o.seller_id = ?
            ORDER BY o.created_at DESC
        ");

        $stmt->execute([$sellerId]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($orders)) {
            $orderIds = array_column($orders, 'id');
            $placeholders = implode(',', array_fill(0, count($orderIds), '?'));

            $itemStmt = $this->db->prepare("
                SELECT
                    oi.*,
                    li.image_path
                FROM cod_order_items oi
                LEFT JOIN (
                    SELECT listing_id, MIN(sort_order) AS first_order
                    FROM listing_images
                    GROUP BY listing_id
                ) first_image ON first_image.listing_id = oi.listing_id
                LEFT JOIN listing_images li
                    ON li.listing_id = first_image.listing_id
                    AND li.sort_order = first_image.first_order
                WHERE oi.order_id IN ($placeholders)
                ORDER BY oi.id ASC
            ");

            $itemStmt->execute($orderIds);
            $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

            $itemsByOrder = [];

            foreach ($items as $item) {
                $itemsByOrder[$item['order_id']][] = $item;
            }

            foreach ($orders as &$order) {
                $order['items'] = $itemsByOrder[$order['id']] ?? [];
            }

            unset($order);
        }

        view('seller-orders/index', [
            'orders' => $orders
        ]);
    }

    public function respond(string $orderId): void
    {
        verify_csrf();

        $sellerId = $this->requireLogin();

        $action = $_POST['action'] ?? '';

        if (!in_array($action, ['accept', 'reject'], true)) {
            header('Location: /unihub-php/seller-orders');
            exit;
        }

        try {
            $this->db->beginTransaction();

            // Lock pesanan supaya tidak diproses dua kali.
            $orderStmt = $this->db->prepare("
                SELECT id, status
                FROM cod_orders
                WHERE id = ?
                  AND seller_id = ?
                FOR UPDATE
            ");

            $orderStmt->execute([$orderId, $sellerId]);
            $order = $orderStmt->fetch(PDO::FETCH_ASSOC);

            if (!$order || $order['status'] !== 'pending') {
                throw new RuntimeException('Pesanan tidak tersedia atau telah diproses.');
            }

            $newStatus = $action === 'accept'
                ? 'accepted'
                : 'rejected';

            // Reject: lepaskan stok yang telah di-reserve.
            if ($action === 'reject') {
                $itemsStmt = $this->db->prepare("
                    SELECT listing_id, quantity
                    FROM cod_order_items
                    WHERE order_id = ?
                      AND listing_id IS NOT NULL
                    FOR UPDATE
                ");

                $itemsStmt->execute([$orderId]);
                $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

                $releaseStmt = $this->db->prepare("
                    UPDATE listings
                    SET reserved_quantity = reserved_quantity - ?
                    WHERE id = ?
                      AND reserved_quantity >= ?
                ");

                foreach ($items as $item) {
                    $quantity = (int) $item['quantity'];

                    $releaseStmt->execute([
                        $quantity,
                        $item['listing_id'],
                        $quantity
                    ]);

                    if ($releaseStmt->rowCount() !== 1) {
                        throw new RuntimeException(
                            'Gagal melepaskan stok untuk salah satu produk.'
                        );
                    }
                }
            }

            // Update status pesanan.
            $updateStmt = $this->db->prepare("
                UPDATE cod_orders
                SET
                    status = ?,
                    seller_responded_at = NOW(),
                    accepted_at = CASE
                        WHEN ? = 'accepted' THEN NOW()
                        ELSE accepted_at
                    END,
                    rejected_at = CASE
                        WHEN ? = 'rejected' THEN NOW()
                        ELSE rejected_at
                    END
                WHERE id = ?
                  AND seller_id = ?
                  AND status = 'pending'
            ");

            $updateStmt->execute([
                $newStatus,
                $newStatus,
                $newStatus,
                $orderId,
                $sellerId
            ]);

            if ($updateStmt->rowCount() !== 1) {
                throw new RuntimeException('Status pesanan gagal dikemaskini.');
            }

            // Rekod sejarah status.
            $logStmt = $this->db->prepare("
                INSERT INTO cod_order_status_logs (
                    order_id,
                    actor_id,
                    old_status,
                    new_status,
                    note
                )
                VALUES (?, ?, 'pending', ?, ?)
            ");

            $note = $action === 'accept'
                ? 'Seller accepted the COD order.'
                : 'Seller rejected the COD order. Reserved stock released.';

            $logStmt->execute([
                $orderId,
                $sellerId,
                $newStatus,
                $note
            ]);

            $this->db->commit();

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            error_log('Seller COD response error: ' . $e->getMessage());
        }

        header('Location: /unihub-php/seller-orders');
        exit;
    }
}
